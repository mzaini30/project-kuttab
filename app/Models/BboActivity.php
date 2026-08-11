<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu penugasan BBO (Belajar Bersama Orang Tua) untuk satu rombel.
 */
class BboActivity extends Model
{
    use HasFactory;

    /**
     * Empat pembiasaan tetap pada bagian A lembar BBO. Teksnya sama pada tiap
     * lembar — hanya poin Tahsin yang dipersonalisasi per santri, sehingga
     * disimpan di sini sebagai template, bukan di basis data.
     *
     * @var array<int, array{judul: string, isi: string}>
     */
    public const PEMBIASAAN = [
        [
            'judul' => 'Sholat 5 waktu',
            'isi' => 'Orangtua membimbing ananda untuk selalu sholat di awal waktu.',
        ],
        [
            'judul' => 'Tahsin/Muroja\'ah/Ziyadah Al Qur\'an',
            // Kalimatnya dilengkapi nama ananda & targetnya saat dicetak.
            'isi' => '',
        ],
        [
            'judul' => 'Mengamalkan adab keseharian',
            'isi' => 'Orangtua selalu membimbing ananda untuk memperhatikan dan mengamalkan adab keseharian (misal adab berbicara, adab berpakaian, adab saat makan/tidur dll) serta mengawasi penggunaan HP/Gadget.',
        ],
        [
            'judul' => 'Belajar Bersama dan dialog Iman',
            'isi' => 'Orangtua membimbing ananda untuk mengerjakan tugas yang diberikan pada poin catatan ustadz ustadzah.',
        ],
    ];

    protected $fillable = [
        'rombel_id',
        'subject_id',
        'title',
        'subject_line',
        'material',
        'instruction',
        'assigned_on',
        'period_end',
        'due_on',
        'attachment_path',
        'tutor_id',
    ];

    protected function casts(): array
    {
        return [
            'assigned_on' => 'date',
            'period_end' => 'date',
            'due_on' => 'date',
        ];
    }

    /**
     * Rentang periode seperti pada kop lembar, mis.
     * "3 Agustus s.d 3 September 2026".
     */
    public function getPeriodLabelAttribute(): string
    {
        $mulai = $this->assigned_on;
        $akhir = $this->period_end;

        if (! $mulai) {
            return '—';
        }

        if (! $akhir) {
            return $mulai->translatedFormat('j F Y');
        }

        // Tahun cukup ditulis sekali bila periodenya tidak menyeberang tahun.
        $awal = $mulai->year === $akhir->year
            ? $mulai->translatedFormat('j F')
            : $mulai->translatedFormat('j F Y');

        return $awal.' s.d '.$akhir->translatedFormat('j F Y');
    }

    /**
     * Nama kelas seperti pada kop lembar, mis. "Kuttab Tsaalits Alif".
     */
    public function getClassLabelAttribute(): string
    {
        $rombel = $this->rombel;

        if (! $rombel) {
            return 'Kuttab';
        }

        return trim('Kuttab '.trim($rombel->level.' '.$rombel->paralel));
    }

    public function rombel(): BelongsTo
    {
        return $this->belongsTo(Rombel::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(BboReport::class);
    }

    /**
     * Kolom tugas per mapel pada bagian "Catatan Ustadz Ustadzah".
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(BboTask::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Siapkan baris laporan untuk santri rombel yang belum punya baris.
     *
     * Aman diulang: hanya menambah yang belum ada, sehingga santri yang
     * masuk rombel belakangan tetap kebagian.
     *
     * @return int jumlah baris baru
     */
    public function prepareReports(): int
    {
        $existing = $this->reports()->pluck('student_id')->all();

        $missing = $this->rombel?->students()
            ->whereNotIn('students.id', $existing)
            ->pluck('students.id')
            ->all() ?? [];

        foreach ($missing as $studentId) {
            $this->reports()->create([
                'student_id' => $studentId,
                'status' => 'belum',
            ]);
        }

        return count($missing);
    }

    /**
     * Berapa santri yang sudah menyetorkan laporan.
     */
    public function submittedCount(): int
    {
        return $this->reports()->where('status', 'sudah')->count();
    }
}
