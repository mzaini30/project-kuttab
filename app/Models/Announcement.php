<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengumuman Humas — tampil di dashboard sesuai sasaran pembacanya.
 */
class Announcement extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'body',
        'category',
        'audience',
        'campus_id',
        'published_at',
        'expires_at',
        'is_pinned',
        'attachment_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'expires_at' => 'date',
            'is_pinned' => 'boolean',
        ];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Pengumuman yang sedang tayang: sudah lewat waktu terbit dan belum kedaluwarsa.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()));
    }

    /**
     * Batasi ke pengumuman yang ditujukan untuk satu peran (plus yang bersasaran "semua").
     */
    public function scopeForAudience(Builder $query, string $audience): Builder
    {
        return $query->whereIn('audience', ['semua', $audience]);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null && $this->published_at->isPast();
    }

    /** @return array<string, string> */
    public static function categoryOptions(): array
    {
        return [
            'umum' => 'Umum',
            'kegiatan' => 'Kegiatan',
            'kajian' => 'Kajian',
            'akademik' => 'Akademik',
            'keuangan' => 'Keuangan',
        ];
    }

    /** @return array<string, string> */
    public static function audienceOptions(): array
    {
        return [
            'semua' => 'Semua',
            'guru' => 'Asatidz / Guru',
            'ortu' => 'Orang Tua / Wali',
        ];
    }
}
