<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'nip',
        'position',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * Materi yang dibuat oleh user ini (khusus role tutor).
     */
    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'tutor_id');
    }

    /**
     * Jadwal yang diampu oleh user ini (khusus role tutor).
     */
    public function teachingSchedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'tutor_id');
    }

    /**
     * Anak-anak (siswa/santri) dari user ini (khusus role parent).
     * Relasi ke tabel students via pivot parent_student.
     */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_student', 'parent_id', 'student_id')
            ->withTimestamps();
    }

    /**
     * Presensi/logbook yang diinput oleh user ini (orang tua atau tutor).
     */
    public function submittedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'submitted_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Role Helpers
    |--------------------------------------------------------------------------
    */

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isTutor(): bool
    {
        return $this->role === 'tutor';
    }

    public function isParent(): bool
    {
        return $this->role === 'parent';
    }

    public function isStudent(): bool
    {
        return $this->role === 'student';
    }

    /**
     * Aplikasi mobile (/m) dipakai guru untuk mengisi nilai di kelas.
     * Super admin ikut diberi akses agar bisa memeriksa tampilannya.
     */
    public function canUseMobileApp(): bool
    {
        return $this->isTutor() || $this->isSuperAdmin();
    }

    /*
    |--------------------------------------------------------------------------
    | Scoping Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * ID siswa yang diampu tutor ini (via jadwal yang ia ampu).
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function taughtStudentIds(): \Illuminate\Support\Collection
    {
        return Student::whereHas('schedules', fn ($q) => $q->where('tutor_id', $this->id))
            ->pluck('id');
    }

    /**
     * ID anak (siswa) milik orang tua ini.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function childrenIds(): \Illuminate\Support\Collection
    {
        return $this->children()->pluck('students.id');
    }

    /**
     * Akses panel per peran:
     * - admin (/admin) : super_admin
     * - guru  (/guru)  : tutor
     * - ortu  (/ortu)  : parent
     * Super admin boleh masuk semua panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return match ($panel->getId()) {
            'admin' => $this->isSuperAdmin(),
            'guru' => $this->isTutor(),
            'ortu' => $this->isParent(),
            default => false,
        };
    }
}
