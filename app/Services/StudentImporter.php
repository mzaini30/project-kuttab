<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor daftar santri dari berkas "DAFTAR HADIR SANTRI ....xlsx".
 *
 * Bentuk berkasnya: satu sheet per rombel, dengan kop
 *
 *     A1  DAFTAR HADIR KUTTAB <LEVEL> <PARALEL>
 *     A2  TAHUN PEMBELAJARAN 2024/2025
 *     A5  NO | NAMA | TANGGAL ... | KET
 *     A7+ 1  | <nama santri>
 *
 * Level & paralel diambil dari judul A1, BUKAN dari nama sheet: nama sheet
 * pada berkas asli menyesatkan (sheet "1A" berisi "AWWAL BA", "5C" berisi
 * "KHAAMIS TA`"). Nama sheet tetap dipakai, tetapi sebagai kode rombel —
 * di situ ia justru cocok dan unik.
 *
 * Impor bersifat idempoten: santri dan rombel yang sudah ada dipakai ulang,
 * tidak digandakan, sehingga berkas yang sama boleh diimpor berulang kali.
 */
class StudentImporter
{
    /**
     * @return array{
     *     sheets: array<int, array<string, mixed>>,
     *     students_created: int,
     *     students_linked: int,
     *     rombels_created: int,
     *     warnings: array<int, string>
     * }
     */
    public function import(
        string $path,
        Campus $campus,
        ?string $academicYear = null,
        bool $createRombels = true,
    ): array {
        $summary = [
            'sheets' => [],
            'students_created' => 0,
            'students_linked' => 0,
            'rombels_created' => 0,
            'warnings' => [],
        ];

        foreach ($this->readSheets($path) as $sheet) {
            $result = $this->importSheet($sheet, $campus, $academicYear, $createRombels);

            $summary['sheets'][] = $result;
            $summary['students_created'] += $result['created'];
            $summary['students_linked'] += $result['linked'];
            $summary['rombels_created'] += $result['rombel_created'] ? 1 : 0;

            if ($result['warning']) {
                $summary['warnings'][] = $result['warning'];
            }
        }

        if ($summary['sheets'] === []) {
            $summary['warnings'][] = 'Tidak ada sheet berisi daftar santri yang bisa dibaca.';
        }

        return $summary;
    }

    /**
     * Impor satu sheet.
     *
     * @param  array{name: string, title: ?string, year: ?string, rows: array<int, array{no: ?int, name: string}>}  $sheet
     * @return array<string, mixed>
     */
    protected function importSheet(array $sheet, Campus $campus, ?string $academicYear, bool $createRombels): array
    {
        $result = [
            'name' => $sheet['name'],
            'title' => $sheet['title'],
            'rombel' => null,
            'created' => 0,
            'linked' => 0,
            'skipped' => 0,
            'rombel_created' => false,
            'warning' => null,
        ];

        $year = $academicYear ?: $sheet['year'];

        if (blank($year)) {
            $result['warning'] = "Sheet \"{$sheet['name']}\": tahun ajaran tidak ditemukan di berkas dan tidak diisi manual — dilewati.";

            return $result;
        }

        [$level, $paralel] = $this->parseTitle($sheet['title']);

        if ($level === null) {
            $result['warning'] = "Sheet \"{$sheet['name']}\": tingkat kuttab tidak dikenali dari judul \"{$sheet['title']}\" — dilewati.";

            return $result;
        }

        $rombel = $this->rombelFor($campus, $year, $level, $paralel, $sheet['name'], $createRombels, $result);

        if (! $rombel) {
            $result['warning'] = "Sheet \"{$sheet['name']}\": rombel {$level} belum ada dan pembuatan rombel baru dimatikan — dilewati.";

            return $result;
        }

        $result['rombel'] = $rombel->name;
        $bentrok = [];

        DB::transaction(function () use ($sheet, $campus, $rombel, $level, $paralel, &$result, &$bentrok): void {
            foreach ($sheet['rows'] as $row) {
                $student = $this->studentFor($campus, $row['name'], $level, $paralel, $result);

                // Nama dipakai sebagai kunci santri, jadi dua anak bernama sama
                // akan terbaca sebagai satu orang. Yang sudah masuk rombel lain
                // pada tahun ajaran yang sama hampir pasti bukan orang yang
                // sama — laporkan, jangan diam-diam digabung.
                $lain = $student->rombels()
                    ->where('rombels.academic_year', $rombel->academic_year)
                    ->whereKeyNot($rombel->getKey())
                    ->pluck('rombels.name');

                if ($lain->isNotEmpty()) {
                    $bentrok[] = $row['name'].' (juga di '.$lain->implode(', ').')';
                }

                // Pivot menyimpan nomor absen; sudah tertaut berarti impor ulang.
                if ($rombel->students()->whereKey($student->getKey())->exists()) {
                    $rombel->students()->updateExistingPivot($student->getKey(), ['roll_number' => $row['no']]);
                    $result['skipped']++;

                    continue;
                }

                $rombel->students()->attach($student->getKey(), ['roll_number' => $row['no']]);
                $result['linked']++;
            }
        });

        if ($bentrok !== []) {
            $result['warning'] = "Sheet \"{$sheet['name']}\": nama ganda pada tahun ajaran yang sama — "
                .implode('; ', $bentrok).'. Periksa apakah memang orang yang sama.';
        }

        return $result;
    }

    /**
     * Santri berdasarkan nama dalam satu kampus, dibuat bila belum ada.
     *
     * Nama jadi kuncinya karena berkas asli memang hanya memuat nama — tidak
     * ada NIS. Pencocokannya tidak peka huruf besar/kecil dan spasi berlebih,
     * sebab berkas aslinya banyak memuat nama berspasi di depan.
     *
     * @param  array<string, mixed>  $result
     */
    protected function studentFor(Campus $campus, string $name, string $level, ?string $paralel, array &$result): Student
    {
        $existing = Student::query()
            ->where('campus_id', $campus->getKey())
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        $kuttab = trim($level.' '.$paralel);

        if ($existing) {
            // Tingkat kuttab hanya dilengkapi bila masih kosong — data yang
            // sudah diisi manual tidak ditimpa oleh berkas lama.
            if (blank($existing->kuttab)) {
                $existing->update(['kuttab' => $kuttab]);
            }

            return $existing;
        }

        $result['created']++;

        // Jenis kelamin & kelas tidak ada pada berkas ini; keduanya memakai
        // nilai bawaan tabel dan dilengkapi kemudian lewat portal.
        return Student::create([
            'campus_id' => $campus->getKey(),
            'name' => $name,
            'kuttab' => $kuttab,
            'status' => 'active',
        ]);
    }

    /**
     * Rombel tujuan sheet ini.
     *
     * @param  array<string, mixed>  $result
     */
    protected function rombelFor(
        Campus $campus,
        string $year,
        string $level,
        ?string $paralel,
        string $code,
        bool $createRombels,
        array &$result,
    ): ?Rombel {
        // Kode unik per kampus & tahun ajaran — kunci alami untuk impor ulang.
        $rombel = Rombel::query()
            ->where('campus_id', $campus->getKey())
            ->where('academic_year', $year)
            ->where('code', $code)
            ->first();

        if ($rombel) {
            return $rombel;
        }

        if (! $createRombels) {
            return null;
        }

        $result['rombel_created'] = true;

        return Rombel::create([
            'campus_id' => $campus->getKey(),
            'academic_year' => $year,
            'level' => $level,
            'paralel' => $paralel,
            'code' => $code,
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Pecah judul A1 menjadi tingkat & paralel.
     *
     * @return array{0: ?string, 1: ?string}
     */
    public function parseTitle(?string $title): array
    {
        if (blank($title)) {
            return [null, null];
        }

        $words = preg_split('/\s+/', trim(preg_replace('/DAFTAR\s+HADIR\s+KUTTAB/i', '', $title))) ?: [];
        $words = array_values(array_filter($words, fn (string $word): bool => $word !== ''));

        $level = null;
        $paralel = null;

        foreach ($words as $word) {
            $key = $this->normalize($word);

            if ($level === null) {
                $level = $this->matchAgainst($key, Rombel::LEVELS);

                if ($level !== null) {
                    continue;
                }
            }

            $paralel ??= $this->matchAgainst($key, Rombel::PARALELS);
        }

        return [$level, $paralel];
    }

    /**
     * @param  array<int, string>  $candidates
     */
    protected function matchAgainst(string $key, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if ($this->normalize($candidate) === $key) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Samakan ejaan yang berbeda-beda antar berkas.
     *
     * Tanda kutip dibuang (BA' / TA` → BA / TA) dan huruf kembar dirapatkan,
     * sehingga "TSALITS" pada berkas cocok dengan "Tsaalits" di aplikasi,
     * begitu pula RAABI'/RABI dan KHAAMIS/KHAMIS.
     */
    protected function normalize(string $value): string
    {
        $letters = preg_replace('/[^A-Z]/', '', mb_strtoupper($value));

        return preg_replace('/(.)\1+/', '$1', (string) $letters) ?? '';
    }

    /**
     * Baca seluruh sheet yang terlihat menjadi bentuk sederhana.
     *
     * @return array<int, array{name: string, title: ?string, year: ?string, rows: array<int, array{no: ?int, name: string}>}>
     */
    protected function readSheets(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);

        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            if (! $sheet->isVisible()) {
                continue;
            }

            $parsed = $this->parseSheet($sheet->getRowIterator());

            // Sheet tanpa satu pun baris santri bukan daftar hadir — lewati
            // diam-diam, berkas nyata kerap menyisakan sheet bantu.
            if ($parsed['rows'] !== []) {
                $sheets[] = ['name' => $sheet->getName()] + $parsed;
            }
        }

        $reader->close();

        return $sheets;
    }

    /**
     * @param  iterable<mixed>  $rows
     * @return array{title: ?string, year: ?string, rows: array<int, array{no: ?int, name: string}>}
     */
    protected function parseSheet(iterable $rows): array
    {
        $title = null;
        $year = null;
        $started = false;
        $students = [];

        foreach ($rows as $row) {
            // Sel bisa berisi tanggal/objek pada berkas nyata; yang bukan
            // skalar tidak berguna di sini dan cukup dianggap kosong.
            $cells = array_map(
                fn ($value): string => is_scalar($value) ? trim((string) $value) : '',
                $row->toArray()
            );

            $first = $cells[0] ?? '';
            $second = $cells[1] ?? '';

            if ($title === null && $first !== '') {
                $title = $first;
            }

            if ($year === null && preg_match('/(\d{4}\s*\/\s*\d{4})/', implode(' ', $cells), $match) === 1) {
                $year = str_replace(' ', '', $match[1]);
            }

            // Baris kepala tabel menandai mulainya daftar santri. Baris sub-kepala
            // (angka tanggal 1–31) ikut terlewat karena kolom NO-nya kosong.
            if (! $started) {
                $started = mb_strtoupper($first) === 'NO' && mb_strtoupper($second) === 'NAMA';

                continue;
            }

            if (! is_numeric($first) || $second === '') {
                continue;
            }

            $students[] = ['no' => (int) $first, 'name' => $second];
        }

        return ['title' => $title, 'year' => $year, 'rows' => $students];
    }
}
