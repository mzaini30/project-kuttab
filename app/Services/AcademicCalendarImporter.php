<?php

namespace App\Services;

use App\Models\AcademicCalendarEvent;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use OpenSpout\Reader\XLSX\Reader;

/**
 * Impor Kalender Pendidikan dari berkas "Template_Import_Kalender_Pendidikan…xlsx".
 *
 * Berkasnya punya dua sheet: "Kegiatan" berisi datanya, "Petunjuk" hanya
 * penjelasan. Hanya sheet yang punya kolom tanggal mulai & nama kegiatan yang
 * dibaca, jadi sheet petunjuk terlewati dengan sendirinya.
 *
 * Baris dikenali lewat KODE KEGIATAN dalam satu tahun pendidikan, sehingga
 * berkas yang sama aman diimpor berulang — yang sudah ada diperbarui, bukan
 * digandakan.
 */
class AcademicCalendarImporter
{
    /**
     * Padanan judul kolom (huruf besar, tanpa spasi ganda) ke nama field.
     *
     * @var array<string, string>
     */
    protected const KOLOM = [
        'KODE KEGIATAN' => 'code',
        'TANGGAL MULAI' => 'start_date',
        'TANGGAL SELESAI' => 'end_date',
        'NAMA KEGIATAN' => 'name',
        'KATEGORI' => 'category',
        'KETERANGAN' => 'description',
        'PENANGGUNG JAWAB' => 'person_in_charge',
        'LOKASI' => 'location',
        'JAM MULAI' => 'start_time',
        'JAM SELESAI' => 'end_time',
        'REMINDER_7_HARI' => 'remind_7',
        'REMINDER_3_HARI' => 'remind_3',
        'REMINDER_1_HARI' => 'remind_1',
        'GRUP_WA' => 'wa_group',
        'STATUS' => 'status',
    ];

    /**
     * @return array{dibuat: int, diperbarui: int, dilewati: int, catatan: array<int, string>}
     */
    public function import(string $path, string $academicYear, ?int $userId = null): array
    {
        $hasil = ['dibuat' => 0, 'diperbarui' => 0, 'dilewati' => 0, 'catatan' => []];

        $reader = new Reader;
        $reader->open($path);

        foreach ($reader->getSheetIterator() as $sheet) {
            if (! $sheet->isVisible()) {
                continue;
            }

            $peta = null;
            $baris = 0;

            foreach ($sheet->getRowIterator() as $row) {
                $baris++;
                $cells = $row->toArray();

                if ($peta === null) {
                    $peta = $this->mapHeader($cells);

                    continue;
                }

                $data = $this->rowToData($cells, $peta);

                if ($data === null) {
                    continue;
                }

                if (blank($data['name']) || $data['start_date'] === null) {
                    $hasil['dilewati']++;
                    $hasil['catatan'][] = "Baris {$baris} pada sheet \"{$sheet->getName()}\" dilewati: nama kegiatan atau tanggal mulai kosong.";

                    continue;
                }

                $this->simpan($data, $academicYear, $userId, $hasil);
            }
        }

        $reader->close();

        if ($hasil['dibuat'] === 0 && $hasil['diperbarui'] === 0 && $hasil['catatan'] === []) {
            $hasil['catatan'][] = 'Tidak ada baris kegiatan yang terbaca. Pastikan berkas memakai sheet "Kegiatan" beserta baris kepala kolomnya.';
        }

        return $hasil;
    }

    /**
     * Petakan posisi kolom dari baris kepala. Mengembalikan null bila baris ini
     * bukan kepala kolom yang dikenali.
     *
     * @param  array<int, mixed>  $cells
     * @return array<string, int>|null
     */
    protected function mapHeader(array $cells): ?array
    {
        $peta = [];

        foreach ($cells as $i => $value) {
            $judul = $this->normalize($value);

            if (isset(self::KOLOM[$judul])) {
                $peta[self::KOLOM[$judul]] = $i;
            }
        }

        // Sheet petunjuk tidak punya dua kolom ini, jadi ikut terlewati.
        return isset($peta['name'], $peta['start_date']) ? $peta : null;
    }

    /**
     * @param  array<int, mixed>  $cells
     * @param  array<string, int>|null  $peta
     * @return array<string, mixed>|null
     */
    protected function rowToData(array $cells, ?array $peta): ?array
    {
        if ($peta === null) {
            return null;
        }

        $ambil = fn (string $field) => isset($peta[$field]) ? ($cells[$peta[$field]] ?? null) : null;

        $mulai = $this->toDate($ambil('start_date'));
        $selesai = $this->toDate($ambil('end_date'));

        return [
            'code' => $this->toText($ambil('code')),
            'name' => $this->toText($ambil('name')),
            'category' => $this->toText($ambil('category')) ?: 'Kegiatan',
            'description' => $this->toText($ambil('description')),
            'person_in_charge' => $this->toText($ambil('person_in_charge')),
            'location' => $this->toText($ambil('location')),
            'start_date' => $mulai,
            // Kegiatan sehari boleh mengosongkan tanggal selesai.
            'end_date' => $selesai ?? $mulai,
            'start_time' => $this->toTime($ambil('start_time')),
            'end_time' => $this->toTime($ambil('end_time')),
            'remind_7' => $this->toBool($ambil('remind_7')),
            'remind_3' => $this->toBool($ambil('remind_3')),
            'remind_1' => $this->toBool($ambil('remind_1')),
            'wa_group' => $this->toText($ambil('wa_group')),
            'status' => $this->toStatus($ambil('status')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array{dibuat: int, diperbarui: int, dilewati: int, catatan: array<int, string>}  $hasil
     */
    protected function simpan(array $data, string $academicYear, ?int $userId, array &$hasil): void
    {
        $data['academic_year'] = $academicYear;

        // Tanpa kode kegiatan tidak ada penanda yang bisa dipercaya untuk
        // mengenali baris yang sama; pakai nama + tanggal mulai sebagai gantinya.
        $kunci = filled($data['code'])
            ? ['academic_year' => $academicYear, 'code' => $data['code']]
            : ['academic_year' => $academicYear, 'name' => $data['name'], 'start_date' => $data['start_date']];

        $existing = AcademicCalendarEvent::query()->where($kunci)->first();

        if ($existing) {
            $existing->update($data);
            $hasil['diperbarui']++;

            return;
        }

        $data['created_by'] = $userId;
        AcademicCalendarEvent::create($data);
        $hasil['dibuat']++;
    }

    // ------------------------------------------------------------ PENYARINGAN

    protected function normalize(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        return preg_replace('/\s+/', ' ', strtoupper(trim((string) $value))) ?? '';
    }

    protected function toText(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    protected function toDate(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance(Carbon::parse($value->format('Y-m-d H:i:s')))->toDateString();
        }

        $text = is_scalar($value) ? trim((string) $value) : '';

        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    protected function toTime(mixed $value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('H:i:s');
        }

        $text = is_scalar($value) ? trim((string) $value) : '';

        if ($text === '') {
            return null;
        }

        try {
            return Carbon::parse($text)->format('H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Kolom reminder pada template berisi YA / TIDAK. Kosong dianggap YA,
     * mengikuti bunyi sheet Petunjuk bahwa reminder adalah perilaku bawaan.
     */
    protected function toBool(mixed $value): bool
    {
        $text = strtoupper(is_scalar($value) ? trim((string) $value) : '');

        return ! in_array($text, ['TIDAK', 'NO', 'N', '0', 'FALSE'], true);
    }

    protected function toStatus(mixed $value): string
    {
        $text = strtoupper(is_scalar($value) ? trim((string) $value) : '');

        return $text === 'NONAKTIF' ? 'nonaktif' : 'aktif';
    }
}
