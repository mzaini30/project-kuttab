<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'campus_id',
        'nis',
        'nik',
        'name',
        'nickname',
        'gender',
        'birth_date',
        'grade_level',
        'kuttab',
        'address',
        'previous_school',
        'registration_class',
        'registered_at',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'registered_at' => 'date',
        ];
    }

    /**
     * User yang mencatat santri ini (guru atau admin).
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Kampus / rumah belajar tempat siswa terdaftar.
     */
    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    /**
     * Orang tua siswa (relasi ke users via pivot parent_student).
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_id')
            ->withTimestamps();
    }

    /**
     * Data orang tua / wali (Ayah, Ibu, Wali) — tabel terpisah untuk pendaftaran & pencarian.
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    /**
     * Jadwal yang diikuti siswa.
     */
    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(Schedule::class, 'schedule_student', 'student_id', 'schedule_id')
            ->withTimestamps();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Tagihan santri (SPP bulanan + biaya sekali/agenda).
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /**
     * Rapot akademik.
     */
    public function reportCards(): HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function rombels(): BelongsToMany
    {
        return $this->belongsToMany(Rombel::class, 'rombel_student')
            ->withPivot('roll_number')
            ->withTimestamps();
    }

    /**
     * Rombel santri pada satu tahun ajaran (satu santri satu rombel per tahun).
     */
    public function currentRombel(?string $academicYear = null): ?Rombel
    {
        return $this->rombels()
            ->when($academicYear, fn ($q) => $q->where('academic_year', $academicYear))
            ->latest('rombels.academic_year')
            ->first();
    }

    public function tahsinReports(): HasMany
    {
        return $this->hasMany(TahsinReport::class);
    }

    public function tahfidzReports(): HasMany
    {
        return $this->hasMany(TahfidzReport::class);
    }

    /**
     * Halaqah Qur'an yang diikuti santri — terpisah dari rombel akademik.
     */
    public function quranClasses(): BelongsToMany
    {
        return $this->belongsToMany(QuranClass::class, 'quran_class_student')
            ->withPivot('roll_number')
            ->withTimestamps();
    }

    /**
     * Riwayat capaian Target Bulanan Qur'an santri ini lintas bulan/tahun.
     */
    public function monthlyTargetAchievements(): HasMany
    {
        return $this->hasMany(MonthlyTargetStudent::class);
    }

    /**
     * Catatan kejadian pada Buku Kasus.
     */
    public function caseBooks(): HasMany
    {
        return $this->hasMany(CaseBook::class);
    }

    /**
     * Surat izin (sakit/keperluan) santri ini.
     */
    public function permits(): HasMany
    {
        return $this->hasMany(StudentPermit::class);
    }

    /**
     * Kasus pembinaan adab santri ini di Klinik Adab.
     */
    public function adabCases(): HasMany
    {
        return $this->hasMany(AdabCase::class);
    }

    /**
     * Pembiayaan GOTAPS yang diterima santri ini.
     */
    public function fosterSponsorships(): HasMany
    {
        return $this->hasMany(FosterSponsorship::class);
    }

    /**
     * Wali asuh yang menanggung santri ini.
     */
    public function fosterGuardians(): BelongsToMany
    {
        return $this->belongsToMany(FosterGuardian::class, 'foster_sponsorships')
            ->withPivot(['amount', 'cycle', 'status'])
            ->withTimestamps();
    }

    /**
     * Label kelas SD yang mudah dibaca, mis. "Kelas 3 SD".
     */
    public function getGradeLabelAttribute(): string
    {
        return 'Kelas '.$this->grade_level.' SD';
    }
}
