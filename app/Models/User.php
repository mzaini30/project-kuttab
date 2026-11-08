<?php

namespace App\Models;

use App\Models\Concerns\LogsActivity;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\AccessControl;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    use LogsActivity;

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

    /** Cache peran, diisi oleh roleModel(). */
    protected ?Role $resolvedRole = null;

    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if ($user->wasChanged(['password', 'role'])) {
                $user->invalidateSessions();
            }
        });
    }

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

    public function canUseApi(): bool
    {
        return $this->isSuperAdmin() || $this->isTutor() || $this->isParent();
    }

    /*
    |--------------------------------------------------------------------------
    | Scoping Helpers
    |--------------------------------------------------------------------------
    */

    /**
     * ID rombel yang ditangani guru ini — sebagai wali kelas, pendamping,
     * maupun pengampu salah satu mata pelajarannya.
     *
     * @return Collection<int, int>
     */
    public function handledRombelIds(): Collection
    {
        return Rombel::query()
            ->where('homeroom_teacher_id', $this->id)
            ->orWhere('assistant_teacher_id', $this->id)
            ->orWhereIn('id', ScoreSheet::query()
                ->where('tutor_id', $this->id)
                ->whereNotNull('rombel_id')
                ->select('rombel_id'))
            ->pluck('id');
    }

    /**
     * ID siswa yang diampu tutor ini.
     *
     * Sumber utamanya rombel — itulah rombongan belajar yang sebenarnya.
     * Jadwal tetap disertakan karena masih dipakai untuk kegiatan yang tidak
     * terikat rombel, dan pernah menjadi satu-satunya sumber di sini.
     *
     * @return Collection<int, int>
     */
    public function taughtStudentIds(): Collection
    {
        $rombelIds = $this->handledRombelIds();

        return Student::query()
            ->whereHas('rombels', fn ($q) => $q->whereIn('rombels.id', $rombelIds))
            ->orWhereHas('schedules', fn ($q) => $q->where('tutor_id', $this->id))
            ->pluck('id');
    }

    /**
     * ID anak (siswa) milik orang tua ini.
     *
     * @return Collection<int, int>
     */
    public function childrenIds(): Collection
    {
        return $this->children()->pluck('students.id');
    }

    /**
     * Sasaran pengumuman yang berlaku bagi pengguna ini.
     *
     * Diturunkan dari panel perannya, bukan dari daftar peran yang ditulis
     * tetap — supaya peran tambahan yang dititipkan ke Portal Guru lewat Hak
     * Akses ikut menerima pengumuman bersasaran "guru" tanpa perlu didaftarkan
     * ulang di sini.
     *
     * Null berarti tanpa penyaringan: pengelola di panel admin melihat seluruh
     * pengumuman termasuk yang bersasaran khusus, sebab merekalah yang
     * menerbitkannya dan perlu memastikan isinya benar sebelum tayang.
     */
    public function announcementAudience(): ?string
    {
        return match ($this->roleModel()?->panel) {
            'guru' => 'guru',
            'ortu' => 'ortu',
            default => null,
        };
    }

    /**
     * Paksa keluar dari seluruh perangkat yang masih login.
     *
     * Cabut sesi web, cookie ingat-saya, dan token API pada seluruh perangkat.
     */
    public function invalidateSessions(): void
    {
        $this->tokens()->delete();
        // forceFill: remember_token bukan kolom fillable, dan perubahannya
        // memang tidak perlu masuk Log Aktivitas.
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $this->getKey())
                ->delete();
        }
    }

    /**
     * Peran pengguna ini pada tabel `roles`. Null bila perannya belum
     * terdaftar di sana.
     */
    public function roleModel(): ?Role
    {
        // Diingat sepanjang instance hidup: canAccessPanel dipanggil berkali-kali
        // dalam satu request.
        return $this->resolvedRole ??= Role::query()->where('key', $this->role)->first();
    }

    /**
     * Akses panel per peran. Peran bawaan tetap seperti semula:
     * - admin (/admin) : super_admin
     * - guru  (/guru)  : tutor
     * - ortu  (/ortu)  : parent
     *
     * Peran tambahan yang dibuat lewat menu Hak Akses memakai kolom `panel`
     * pada tabel roles. Menu yang terlihat di dalamnya diatur terpisah oleh
     * {@see AccessControl}.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $allowed = match ($panel->getId()) {
            'guru' => $this->isTutor(),
            'ortu' => $this->isParent(),
            default => false,
        };

        if ($allowed) {
            return true;
        }

        return $this->roleModel()?->panel === $panel->getId();
    }
}
