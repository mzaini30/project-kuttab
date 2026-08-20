<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu hari kerja pada Jurnal Kehadiran Asatidzah.
 */
class TeacherAttendanceDay extends Model
{
    use HasFactory;

    /** Kehadiran guru pada hari itu. Terlambat bukan status — lihat is_late. */
    public const STATUSES = [
        'hadir' => 'Hadir',
        'sakit' => 'Sakit',
        'izin' => 'Izin',
        'cuti' => 'Cuti',
    ];

    /**
     * Kolom kegiatan, dikelompokkan seperti kepala tabel berkas asli.
     *
     * Satu-satunya sumber daftar kegiatan. Labelnya sengaja berdiri sendiri
     * (mis. "Digantikan — Titip Tugas") supaya tetap terbaca di tempat yang
     * tidak menampilkan nama kelompoknya, seperti baris rekap.
     *
     * @var array<string, array<string, string>>
     */
    public const ACTIVITY_GROUPS = [
        'KBM & Kelas' => [
            'mapel_1' => 'Mapel 1',
            'mapel_2' => 'Mapel 2',
            'pendamping_mapel_1' => 'Pendamping Mapel 1',
            'pendamping_mapel_2' => 'Pendamping Mapel 2',
        ],
        "Kelas Qur'an" => [
            'tahsin_tahfidz' => 'Tahsin/Tahfidz',
            'juziyah' => 'Juziyah',
            'naik_buku' => 'Naik Buku',
        ],
        'Digantikan' => [
            'digantikan_titip_tugas' => 'Digantikan — Titip Tugas',
            'digantikan_tanpa_tugas' => 'Digantikan — Tidak Ada Tugas',
        ],
        'Menggantikan' => [
            'menggantikan_penuh' => 'Menggantikan — Mengajar Penuh',
            'menggantikan_tugas' => 'Menggantikan — Memberi Tugas',
        ],
        'Piket' => [
            'piket_datang' => 'Piket Datang',
            'piket_pulang' => 'Piket Pulang',
        ],
        'Lainnya' => [
            'hadir_rapat' => 'Hadir Rapat',
            'kegiatan_lain' => 'Kegiatan Lain',
        ],
    ];

    protected $fillable = [
        'teacher_attendance_period_id',
        'worked_on',
        'arrived_at',
        'left_at',
        'status',
        'is_late',
        'activities',
        'notes',
    ];

    protected $casts = [
        'worked_on' => 'date',
        'is_late' => 'boolean',
        'activities' => 'array',
    ];

    /**
     * Seluruh kegiatan sebagai daftar datar [kunci => label].
     *
     * @return array<string, string>
     */
    public static function activities(): array
    {
        return array_merge(...array_values(self::ACTIVITY_GROUPS));
    }

    /**
     * Kunci seluruh kegiatan — dipakai untuk validasi dan pencacahan rekap.
     *
     * @return array<int, string>
     */
    public static function activityKeys(): array
    {
        return array_keys(self::activities());
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(TeacherAttendancePeriod::class, 'teacher_attendance_period_id');
    }

    /** Apakah kegiatan tertentu ditandai pada hari ini? */
    public function hasActivity(string $key): bool
    {
        return in_array($key, $this->activities ?? [], true);
    }

    public function getDayDateLabelAttribute(): ?string
    {
        return $this->worked_on?->translatedFormat('l, d M Y');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Jam tiba–pulang, mis. "07:15 – 15:30". */
    public function getTimeLabelAttribute(): ?string
    {
        if (blank($this->arrived_at) && blank($this->left_at)) {
            return null;
        }

        return trim(self::hour($this->arrived_at) . ' – ' . self::hour($this->left_at));
    }

    public static function hour(?string $value): string
    {
        return $value ? substr($value, 0, 5) : '';
    }
}
