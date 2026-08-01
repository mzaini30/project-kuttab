<?php

namespace App\Services;

use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor daftar santri dari Excel. Dua bentuk berkas diterima.
 *
 * 1. DAFTAR HADIR — satu sheet per rombel, dengan kop
 *
 *        A1  DAFTAR HADIR KUTTAB <LEVEL> <PARALEL>
 *        A2  TAHUN PEMBELAJARAN 2024/2025
 *        A5  NO | NAMA | TANGGAL ... | KET
 *        A7+ 1  | <nama santri>
 *
 *    Level & paralel diambil dari judul A1, BUKAN dari nama sheet: nama sheet
 *    pada berkas asli menyesatkan (sheet "1A" berisi "AWWAL BA", "5C" berisi
 *    "KHAAMIS TA`"). Nama sheet tetap dipakai, tetapi sebagai kode rombel —
 *    di situ ia justru cocok dan unik. Santri langsung ditautkan ke rombelnya.
 *
 * 2. TABEL DATAR — satu baris per santri dengan baris kepala bernama, mis.
 *
 *        No | Nama Lengkap | Kampus / Rumah Belajar | Jenis Kelamin | Kelas (SD)
 *
 *    Urutan kolom bebas dan yang tidak dikenali diabaikan; yang wajib hanya
 *    kolom nama. Bentuk ini TIDAK menautkan santri ke rombel — tanpa tahun
 *    ajaran dan tingkat, rombel tidak bisa ditentukan tanpa menebak.
 *
 * Keduanya dibedakan dari baris kepalanya: "NO" + "NAMA" persis berarti daftar
 * hadir, selain itu tabel datar.
 *
 * Impor bersifat idempoten: santri, rombel, dan tautan yang sudah ada dipakai
 * ulang, sehingga berkas yang sama boleh diimpor berulang kali.
 */
class StudentImporter
{
    /**
     * Nama kolom yang dikenali pada tabel datar, beserta padanannya.
     *
     * Urutannya penting: yang lebih khusus diperiksa lebih dulu, supaya
     * "Nama Panggilan" tidak tertangkap sebagai kolom nama dan "Kelas Kuttab"
     * tidak tertangkap sebagai kelas SD.
     *
     * @var array<string, array<int, string>>
     */
    private const FLAT_COLUMNS = [
        'nis' => ['nis', 'nomor induk'],
        'nickname' => ['nama panggilan', 'panggilan'],
        'name' => ['nama lengkap', 'nama santri', 'nama siswa', 'nama'],
        'gender' => ['jenis kelamin', 'jk'],
        'campus' => ['kampus', 'rumah belajar'],
        'kuttab' => ['kuttab', 'rombel'],
        'grade' => ['kelas'],
    ];

    /**
     * @return array{
     *     sheets: array<int, array<string, mixed>>,
     *     students_created: int,
     *     students_linked: int,
     *     students_updated: int,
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
            'students_updated' => 0,
            'rombels_created' => 0,
            'warnings' => [],
        ];

        foreach ($this->readSheets($path) as $sheet) {
            $result = $this->isAttendanceSheet($sheet['rows'])
                ? $this->importAttendanceSheet($sheet, $campus, $academicYear, $createRombels)
                : $this->importFlatSheet($sheet, $campus);

            if ($result === null) {
                continue;
            }

            $summary['sheets'][] = $result;
            $summary['students_created'] += $result['created'];
            $summary['students_linked'] += $result['linked'];
            $summary['students_updated'] += $result['updated'];
            $summary['rombels_created'] += $result['rombel_created'] ? 1 : 0;

            foreach ($result['warnings'] as $warning) {
                $summary['warnings'][] = $warning;
            }
        }

        if ($summary['sheets'] === []) {
            $summary['warnings'][] = 'Tidak ada sheet berisi daftar santri yang bisa dibaca. '
                .'Pastikan ada baris kepala bernama (mis. "Nama Lengkap") atau kepala "NO | NAMA" untuk berkas daftar hadir.';
        }

        return $summary;
    }

    /**
     * Kerangka hasil satu sheet.
     *
     * @return array<string, mixed>
     */
    protected function blankResult(string $name, ?string $label = null): array
    {
        return [
            'name' => $name,
            'label' => $label,
            'title' => null,
            'rombel' => null,
            'created' => 0,
            'linked' => 0,
            'updated' => 0,
            'skipped' => 0,
            'rombel_created' => false,
            'warnings' => [],
        ];
    }

    // ------------------------------------------------------------ TABEL DATAR

    /**
     * @param  array{name: string, rows: array<int, array<int, string>>}  $sheet
     * @return array<string, mixed>|null
     */
    protected function importFlatSheet(array $sheet, Campus $fallbackCampus): ?array
    {
        $columns = null;
        $rows = [];

        foreach ($sheet['rows'] as $cells) {
            if ($columns === null) {
                $found = $this->mapFlatColumns($cells);

                // Baris kepala baru sah bila kolom namanya ketemu.
                if (isset($found['name'])) {
                    $columns = $found;
                }

                continue;
            }

            $name = trim($cells[$columns['name']] ?? '');

            if ($name !== '') {
                $rows[] = $cells;
            }
        }

        if ($columns === null || $rows === []) {
            return null;
        }

        $result = $this->blankResult($sheet['name'], 'Daftar santri');
        $campusMisses = [];

        DB::transaction(function () use ($rows, $columns, $fallbackCampus, &$result, &$campusMisses): void {
            foreach ($rows as $cells) {
                $value = fn (string $field): ?string => isset($columns[$field])
                    ? (trim($cells[$columns[$field]] ?? '') ?: null)
                    : null;

                $campus = $this->campusFor($value('campus'), $fallbackCampus, $campusMisses);

                $this->upsertStudent($campus, trim($cells[$columns['name']]), [
                    'nis' => $value('nis'),
                    'nickname' => $value('nickname'),
                    'gender' => $this->parseGender($value('gender')),
                    'grade_level' => $this->parseGrade($value('grade')),
                    'kuttab' => $value('kuttab'),
                ], $result);
            }
        });

        if ($campusMisses !== []) {
            $result['warnings'][] = 'Kampus tidak dikenali: '.implode(', ', array_keys($campusMisses))
                .". Santrinya dimasukkan ke \"{$fallbackCampus->name}\" — buat dulu kampusnya bila ingin terpisah.";
        }

        return $result;
    }

    /**
     * Petakan baris kepala tabel datar menjadi [field => indeks kolom].
     *
     * @param  array<int, string>  $cells
     * @return array<string, int>
     */
    protected function mapFlatColumns(array $cells): array
    {
        $columns = [];

        foreach ($cells as $index => $cell) {
            $header = mb_strtolower(trim(preg_replace('/\s+/', ' ', $cell) ?? ''));

            if ($header === '') {
                continue;
            }

            foreach (self::FLAT_COLUMNS as $field => $aliases) {
                if (isset($columns[$field])) {
                    continue;
                }

                foreach ($aliases as $alias) {
                    if ($this->headerMatches($header, $alias)) {
                        $columns[$field] = $index;

                        continue 3;
                    }
                }
            }
        }

        return $columns;
    }

    /**
     * Apakah nama kolom memuat kata kunci ini?
     *
     * Harus utuh sebagai kata, bukan sekadar potongan huruf: "Jenis Kelamin"
     * mengandung "nis" di tengah kata "jenis", dan pernah membuat kolom jenis
     * kelamin terbaca sebagai kolom NIS.
     */
    protected function headerMatches(string $header, string $alias): bool
    {
        return preg_match('/\b'.preg_quote($alias, '/').'\b/u', $header) === 1;
    }

    /**
     * Buat atau lengkapi satu santri.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, mixed>  $result
     */
    protected function upsertStudent(Campus $campus, string $name, array $fields, array &$result): Student
    {
        $fields = array_filter($fields, fn ($value): bool => $value !== null && $value !== '');

        if ($student = $this->findStudent($campus, $name)) {
            // Hanya kolom yang masih kosong yang dilengkapi — isian yang sudah
            // dirapikan lewat portal tidak boleh dirusak berkas lama.
            $isi = array_filter($fields, fn ($value, string $key): bool => blank($student->{$key}),
                ARRAY_FILTER_USE_BOTH);

            if ($isi !== []) {
                $student->update($isi);
                $result['updated']++;
            } else {
                $result['skipped']++;
            }

            return $student;
        }

        $result['created']++;

        return Student::create($fields + [
            'campus_id' => $campus->getKey(),
            'name' => $name,
            'status' => 'active',
            // Penanda pencatat: santri hasil impor yang belum masuk rombel
            // tetap terlihat oleh guru yang mengimpornya.
            'created_by' => auth()->id(),
        ]);
    }

    /**
     * Kampus dari kolom berkas, jatuh ke pilihan form bila tidak dikenali.
     *
     * Pencocokannya longgar: berkas menulis "KAHOI" sedangkan kampus tercatat
     * sebagai "Kampus Kahoi". Bila cocoknya lebih dari satu, dianggap tidak
     * pasti dan tetap memakai pilihan form.
     *
     * @param  array<string, bool>  $misses
     */
    protected function campusFor(?string $name, Campus $fallback, array &$misses): Campus
    {
        if (blank($name)) {
            return $fallback;
        }

        $needle = mb_strtolower(trim($name));

        $matches = Campus::all()->filter(function (Campus $campus) use ($needle): bool {
            $candidate = mb_strtolower($campus->name);

            return $candidate === $needle
                || str_contains($candidate, $needle)
                || str_contains($needle, $candidate);
        });

        if ($matches->count() === 1) {
            return $matches->first();
        }

        $misses[$name] = true;

        return $fallback;
    }

    /** "Laki-laki" / "L" → L, "Perempuan" / "P" → P. */
    protected function parseGender(?string $value): ?string
    {
        $key = mb_strtolower(trim((string) $value));

        return match (true) {
            $key === '' => null,
            str_contains($key, 'perempuan'), str_contains($key, 'wanita'), $key === 'p' => 'P',
            str_contains($key, 'laki'), str_contains($key, 'pria'), $key === 'l' => 'L',
            default => null,
        };
    }

    /** "Kelas 1" / "1" → 1. Di luar 1–6 diabaikan. */
    protected function parseGrade(?string $value): ?int
    {
        if (preg_match('/\d+/', (string) $value, $match) !== 1) {
            return null;
        }

        $grade = (int) $match[0];

        return ($grade >= 1 && $grade <= 6) ? $grade : null;
    }

    // ----------------------------------------------------------- DAFTAR HADIR

    /**
     * Sheet daftar hadir dikenali dari kepala "NO | NAMA" yang persis.
     *
     * @param  array<int, array<int, string>>  $rows
     */
    protected function isAttendanceSheet(array $rows): bool
    {
        foreach ($rows as $cells) {
            if (mb_strtoupper($cells[0] ?? '') === 'NO' && mb_strtoupper($cells[1] ?? '') === 'NAMA') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array{name: string, rows: array<int, array<int, string>>}  $sheet
     * @return array<string, mixed>
     */
    protected function importAttendanceSheet(array $sheet, Campus $campus, ?string $academicYear, bool $createRombels): array
    {
        $parsed = $this->parseAttendanceSheet($sheet['rows']);

        $result = $this->blankResult($sheet['name']);
        $result['title'] = $parsed['title'];

        $year = $academicYear ?: $parsed['year'];

        if (blank($year)) {
            $result['warnings'][] = "Sheet \"{$sheet['name']}\": tahun ajaran tidak ditemukan di berkas dan tidak diisi manual — dilewati.";

            return $result;
        }

        [$level, $paralel] = $this->parseTitle($parsed['title']);

        if ($level === null) {
            $result['warnings'][] = "Sheet \"{$sheet['name']}\": tingkat kuttab tidak dikenali dari judul \"{$parsed['title']}\" — dilewati.";

            return $result;
        }

        $rombel = $this->rombelFor($campus, $year, $level, $paralel, $sheet['name'], $createRombels, $result);

        if (! $rombel) {
            $result['warnings'][] = "Sheet \"{$sheet['name']}\": rombel {$level} belum ada dan pembuatan rombel baru dimatikan — dilewati.";

            return $result;
        }

        $result['rombel'] = $rombel->name;
        $result['label'] = $rombel->name;
        $bentrok = [];

        DB::transaction(function () use ($parsed, $campus, $rombel, $level, $paralel, &$result, &$bentrok): void {
            foreach ($parsed['rows'] as $row) {
                $student = $this->upsertStudent($campus, $row['name'], [
                    'kuttab' => trim($level.' '.$paralel),
                ], $result);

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

                    continue;
                }

                $rombel->students()->attach($student->getKey(), ['roll_number' => $row['no']]);
                $result['linked']++;
            }
        });

        if ($bentrok !== []) {
            $result['warnings'][] = "Sheet \"{$sheet['name']}\": nama ganda pada tahun ajaran yang sama — "
                .implode('; ', $bentrok).'. Periksa apakah memang orang yang sama.';
        }

        return $result;
    }

    /**
     * Santri berdasarkan nama dalam satu kampus.
     *
     * Nama jadi kuncinya karena berkas asli kerap hanya memuat nama. Pencocokan
     * tidak peka huruf besar/kecil dan spasi berlebih, sebab berkas aslinya
     * banyak memuat nama berspasi di depan.
     */
    protected function findStudent(Campus $campus, string $name): ?Student
    {
        return Student::query()
            ->where('campus_id', $campus->getKey())
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();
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

    // ------------------------------------------------------------- PEMBACAAN

    /**
     * Baca seluruh sheet yang terlihat menjadi matriks teks.
     *
     * @return array<int, array{name: string, rows: array<int, array<int, string>>}>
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

            $rows = [];

            foreach ($sheet->getRowIterator() as $row) {
                // Sel bisa berisi tanggal/objek pada berkas nyata; yang bukan
                // skalar tidak berguna di sini dan cukup dianggap kosong.
                $rows[] = array_map(
                    fn ($value): string => is_scalar($value) ? trim((string) $value) : '',
                    $row->toArray()
                );
            }

            if ($rows !== []) {
                $sheets[] = ['name' => $sheet->getName(), 'rows' => $rows];
            }
        }

        $reader->close();

        return $sheets;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{title: ?string, year: ?string, rows: array<int, array{no: ?int, name: string}>}
     */
    protected function parseAttendanceSheet(array $rows): array
    {
        $title = null;
        $year = null;
        $started = false;
        $students = [];

        foreach ($rows as $cells) {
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
