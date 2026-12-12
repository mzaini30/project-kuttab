<?php

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Mobile\Concerns\HandlesSheetForms;
use App\Models\ScoreSheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengisian nilai berorientasi PER PERTEMUAN: guru memilih pertemuan, lalu
 * mengisi satu nilai untuk seluruh santri sekelas dalam satu layar.
 *
 * Ini kebalikan dari portal web yang berorientasi per santri — dan jauh lebih
 * cepat dipakai di ponsel sesaat setelah mengajar.
 */
class ScoreController extends Controller
{
    use HandlesSheetForms;

    /** Kolom akademik yang boleh diisi lewat aplikasi mobile. */
    private const ACADEMIC = [
        'assignments' => ['label' => 'Tugas Harian', 'max' => ScoreSheet::MAX_ASSIGNMENTS],
        'quizzes' => ['label' => 'Ulangan Harian', 'max' => ScoreSheet::MAX_QUIZZES],
    ];

    // ------------------------------------------------------------------ SIKAP

    public function sikap(ScoreSheet $sheet, Request $request): View
    {
        $this->authorizeSheet($sheet);

        $index = $this->boundedIndex($request, ScoreSheet::MAX_ATTITUDE_MEETINGS);
        $slot = $this->sikapSlotMeta($index);
        $aspek = $index >= 6
            ? ['d' => 'Kedisiplinan', 't' => 'Ketertiban', 'j' => 'Kejujuran']
            : ['d' => 'Kedisiplinan', 't' => 'Ketertiban', 'a' => 'Keaktifan'];
        $rows = $this->rows($sheet);

        // Hitung isian pada 7 slot selain slot aktif agar tombol "Semua 30 (1–8)"
        // dapat mendeteksi nilai yang sudah terisi lintas seluruh nomor 1–8.
        $otherSlotsFilled = 0;
        $otherSlotsNon30 = 0;
        $otherSlotsEmpty = 0;

        foreach ($rows as $row) {
            for ($slotIdx = 0; $slotIdx < ScoreSheet::MAX_ATTITUDE_MEETINGS; $slotIdx++) {
                if ($slotIdx === $index) {
                    continue;
                }

                foreach ($row->attitudeSlotAspects($slotIdx) as $val) {
                    if ($val === null || $val === '') {
                        $otherSlotsEmpty++;
                    } else {
                        $otherSlotsFilled++;
                        if ((int) $val !== 30) {
                            $otherSlotsNon30++;
                        }
                    }
                }
            }
        }

        return view('mobile.sikap', [
            'sheet' => $sheet,
            'rows' => $rows,
            'index' => $index,
            'max' => ScoreSheet::MAX_ATTITUDE_MEETINGS,
            'slot' => $slot,
            'tanggal' => $sheet->dateLabel('meeting_dates', $index),
            'aspek' => $aspek,
            'pilihan' => ScoreSheet::ASPECT_SCORES,
            'otherSlotsFilled' => $otherSlotsFilled,
            'otherSlotsNon30' => $otherSlotsNon30,
            'otherSlotsEmpty' => $otherSlotsEmpty,
        ]);
    }

    public function simpanSikap(ScoreSheet $sheet, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);

        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0', 'max:'.(ScoreSheet::MAX_ATTITUDE_MEETINGS - 1)],
            'nilai' => ['array'],
            'nilai.*.d' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.t' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.a' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.j' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
        ]);

        foreach ($this->rows($sheet) as $row) {
            $aspects = $data['nilai'][$row->id] ?? null;

            if ($aspects === null) {
                continue;
            }

            $row->setAttitudeSlotAspects((int) $data['index'], $aspects);
            $row->save();
        }

        $slot = $this->sikapSlotMeta((int) $data['index']);

        return $this->tersimpan($request, 'Nilai '.$slot['pesan'].' tersimpan.');
    }

    /**
     * Isi nilai sikap menjadi 30 untuk seluruh slot 1–8 (harian 1–6, MID 7, Semester 8).
     * Mode `all` menimpa seluruh isian; `empty_only` hanya mengisi aspek yang masih kosong.
     */
    public function isiSemuaSikap(ScoreSheet $sheet, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);

        $data = $request->validate([
            'mode' => ['required', 'string', 'in:all,empty_only'],
            'index' => ['nullable', 'integer', 'min:0', 'max:'.(ScoreSheet::MAX_ATTITUDE_MEETINGS - 1)],
            'nilai' => ['nullable', 'array'],
            'nilai.*.d' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.t' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.a' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
            'nilai.*.j' => ['nullable', 'integer', 'in:'.implode(',', ScoreSheet::ASPECT_SCORES)],
        ]);

        $mode = $data['mode'];
        $activeIndex = isset($data['index']) ? (int) $data['index'] : null;
        $rows = $this->rows($sheet);

        if ($rows->isEmpty()) {
            return $this->tersimpan($request, 'Belum ada santri pada lembar ini.');
        }

        foreach ($rows as $row) {
            // Simpan dulu perubahan terbaru pada slot aktif sebelum mengisi yang kosong.
            if ($activeIndex !== null && isset($data['nilai'][$row->id])) {
                $row->setAttitudeSlotAspects($activeIndex, $data['nilai'][$row->id]);
            }

            for ($slotIdx = 0; $slotIdx < ScoreSheet::MAX_ATTITUDE_MEETINGS; $slotIdx++) {
                $keys = $slotIdx >= 6 ? ['d', 't', 'j'] : ['d', 't', 'a'];

                if ($mode === 'all') {
                    $updated = array_fill_keys($keys, 30);
                } else {
                    $current = $row->attitudeSlotAspects($slotIdx);
                    $updated = [];

                    foreach ($keys as $key) {
                        $val = $current[$key] ?? null;
                        $updated[$key] = ($val === null || $val === '') ? 30 : (int) $val;
                    }
                }

                $row->setAttitudeSlotAspects($slotIdx, $updated);
            }

            $row->save();
        }

        $pesan = $mode === 'all'
            ? 'Semua nilai sikap (nomor 1–8) telah diubah menjadi 30.'
            : 'Nilai sikap yang kosong (nomor 1–8) telah diisi menjadi 30. Nilai yang sudah terisi tetap dipertahankan.';

        return $this->tersimpan($request, $pesan);
    }

    // --------------------------------------------------------------- AKADEMIK

    public function akademik(ScoreSheet $sheet, string $jenis, Request $request): View
    {
        $this->authorizeSheet($sheet);
        $meta = $this->academicMeta($jenis);

        $index = $this->boundedIndex($request, $meta['max']);
        $dateColumn = $jenis === 'assignments' ? 'assignment_dates' : 'quiz_dates';

        return view('mobile.akademik', [
            'sheet' => $sheet,
            'rows' => $this->rows($sheet),
            'jenis' => $jenis,
            'judul' => $meta['label'],
            'index' => $index,
            'max' => $meta['max'],
            'tanggal' => $sheet->dateLabel($dateColumn, $index),
        ]);
    }

    public function simpanAkademik(ScoreSheet $sheet, string $jenis, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);
        $meta = $this->academicMeta($jenis);
        $this->normalizeDecimalInput($request, 'nilai');

        $data = $request->validate([
            'index' => ['required', 'integer', 'min:0', 'max:'.($meta['max'] - 1)],
            'nilai' => ['array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        foreach ($this->rows($sheet) as $row) {
            if (! array_key_exists($row->id, $data['nilai'] ?? [])) {
                continue;
            }

            $row->setScoreAt($jenis, (int) $data['index'], $data['nilai'][$row->id]);
            $row->save();
        }

        return $this->tersimpan($request, $meta['label'].' ke-'.($data['index'] + 1).' tersimpan.');
    }

    // ------------------------------------------------------------------ UJIAN

    public function ujian(ScoreSheet $sheet, string $jenis): View
    {
        $this->authorizeSheet($sheet);
        $column = $this->examColumn($jenis);

        return view('mobile.ujian', [
            'sheet' => $sheet,
            'rows' => $this->rows($sheet),
            'jenis' => $jenis,
            'judul' => $jenis === 'mid' ? 'Nilai MID Semester' : 'Nilai Ujian Semester',
            'column' => $column,
        ]);
    }

    public function simpanUjian(ScoreSheet $sheet, string $jenis, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);
        $column = $this->examColumn($jenis);
        $this->normalizeDecimalInput($request, 'nilai');

        $data = $request->validate([
            'nilai' => ['array'],
            'nilai.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        foreach ($this->rows($sheet) as $row) {
            if (! array_key_exists($row->id, $data['nilai'] ?? [])) {
                continue;
            }

            $value = $data['nilai'][$row->id];
            $row->update([$column => ($value === null || $value === '') ? null : (float) $value]);
        }

        return $this->tersimpan($request, 'Nilai tersimpan.');
    }

    // ------------------------------------------------------ NILAI AKHIR (NAK)

    public function nak(ScoreSheet $sheet): View
    {
        $this->authorizeSheet($sheet);

        return view('mobile.nak', [
            'sheet' => $sheet,
            'rows' => $this->rows($sheet),
        ]);
    }

    public function simpanNak(ScoreSheet $sheet, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizeSheet($sheet);
        $this->normalizeDecimalInput($request, 'remidi');

        $data = $request->validate([
            'remidi' => ['array'],
            'remidi.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $lowerCount = 0;

        foreach ($this->rows($sheet) as $row) {
            if (! array_key_exists($row->id, $data['remidi'] ?? [])) {
                continue;
            }

            $value = $data['remidi'][$row->id];
            $computed = $row->academic_computed;

            // Bila kosong atau sama persis dengan NAK hasil hitung (1 desimal),
            // simpan null agar nilai tetap mengikuti perubahan NTH/NUH/MID/Smt
            // tanpa menandai santri yang tidak ikut remidi.
            if (
                $value === null
                || $value === ''
                || ($computed !== null && abs((float) $value - round($computed, 1)) < 0.0001)
            ) {
                $override = null;
            } else {
                $override = (float) $value;
                if ($computed !== null && $override < round($computed, 1)) {
                    $lowerCount++;
                }
            }

            $row->update(['academic_override' => $override]);
        }

        $pesan = $lowerCount > 0
            ? "Nilai remidi tersimpan (peringatan: {$lowerCount} santri di bawah NAK)."
            : 'Nilai remidi (NAK) tersimpan.';

        if ($lowerCount > 0 && ! $request->expectsJson()) {
            session()->flash('warning', "Peringatan: {$lowerCount} santri memiliki nilai Remidi lebih kecil dari NAK.");
        }

        return $this->tersimpan($request, $pesan);
    }

    // ------------------------------------------------------------------ REKAP

    public function rekap(ScoreSheet $sheet): View
    {
        $this->authorizeSheet($sheet);

        return view('mobile.rekap', [
            'sheet' => $sheet,
            'rows' => $this->rows($sheet),
        ]);
    }

    // ----------------------------------------------------------------- HELPER

    /**
     * Baris nilai diurutkan seperti daftar hadir (nama santri).
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\ScoreSheetStudent>
     */
    protected function rows(ScoreSheet $sheet)
    {
        return $sheet->rows()
            ->with('student')
            ->get()
            ->each(fn ($row) => $row->setRelation('scoreSheet', $sheet))
            ->sortBy(fn ($row): string => $row->student?->name ?? '')
            ->values();
    }

    /**
     * @return array{label: string, max: int}
     */
    protected function academicMeta(string $jenis): array
    {
        abort_unless(isset(self::ACADEMIC[$jenis]), Response::HTTP_NOT_FOUND);

        return self::ACADEMIC[$jenis];
    }

    protected function examColumn(string $jenis): string
    {
        abort_unless(in_array($jenis, ['mid', 'semester'], true), Response::HTTP_NOT_FOUND);

        return $jenis === 'mid' ? 'mid_score' : 'semester_score';
    }

    /**
     * Label dan arahan tiap slot pengisian nilai sikap (1–6 harian, 7 MID, 8 semester).
     *
     * @return array{jenis: string, judul: string, keterangan: string, tombol: string, pesan: string}
     */
    protected function sikapSlotMeta(int $index): array
    {
        return match ($index) {
            6 => [
                'jenis' => 'mid',
                'judul' => 'Penilaian Sikap MID Semester',
                'keterangan' => 'Kolom 7 · MID Semester',
                'tombol' => 'Simpan Sikap MID Semester',
                'pesan' => 'sikap MID semester',
            ],
            7 => [
                'jenis' => 'semester',
                'judul' => 'Penilaian Sikap Semester',
                'keterangan' => 'Kolom 8 · Semester',
                'tombol' => 'Simpan Sikap Semester',
                'pesan' => 'sikap semester',
            ],
            default => [
                'jenis' => 'harian',
                'judul' => 'Pertemuan '.($index + 1),
                'keterangan' => 'Penilaian Sikap Harian',
                'tombol' => 'Simpan Pertemuan '.($index + 1),
                'pesan' => 'sikap harian pertemuan '.($index + 1),
            ],
        };
    }

    /**
     * Ubah pemisah desimal koma menjadi titik sebelum validasi numerik.
     */
    protected function normalizeDecimalInput(Request $request, string $field): void
    {
        $values = $request->input($field);

        if (! is_array($values)) {
            return;
        }

        $request->merge([
            $field => array_map(
                fn ($v) => is_string($v) ? str_replace(',', '.', trim($v)) : $v,
                $values,
            ),
        ]);
    }

    protected function boundedIndex(Request $request, int $max): int
    {
        return max(0, min($max - 1, (int) $request->integer('ke')));
    }
}
