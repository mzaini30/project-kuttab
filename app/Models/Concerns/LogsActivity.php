<?php

namespace App\Models\Concerns;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat pembuatan, perubahan, dan penghapusan model ke Log Aktivitas.
 *
 * Yang disimpan pada perubahan hanya kolom yang benar-benar berubah beserta
 * nilai sebelum & sesudahnya, supaya jejaknya ringkas dan langsung terbaca.
 */
trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(fn (Model $model) => $model->recordActivity('created'));

        static::updated(function (Model $model): void {
            $changes = $model->loggableChanges();

            // Simpanan yang tidak mengubah apa pun tidak perlu dicatat.
            if ($changes !== []) {
                $model->recordActivity('updated', $changes);
            }
        });

        static::deleted(fn (Model $model) => $model->recordActivity('deleted'));
    }

    /**
     * Kolom yang tidak menarik untuk dicatat.
     *
     * @return array<int, string>
     */
    protected function activityExcept(): array
    {
        return ['updated_at', 'created_at', 'remember_token', 'password'];
    }

    /**
     * Label yang mewakili baris ini pada daftar log.
     */
    public function activityLabel(): ?string
    {
        foreach (['name', 'title', 'label'] as $attribute) {
            if (filled($this->getAttribute($attribute))) {
                return (string) $this->getAttribute($attribute);
            }
        }

        return class_basename(static::class).' #'.$this->getKey();
    }

    /**
     * Perubahan yang layak dicatat: [kolom => [sebelum, sesudah]].
     *
     * @return array<string, array{0: mixed, 1: mixed}>
     */
    public function loggableChanges(): array
    {
        $except = $this->activityExcept();
        $changes = [];

        foreach ($this->getChanges() as $key => $new) {
            if (in_array($key, $except, true)) {
                continue;
            }

            $changes[$key] = [$this->getOriginal($key), $new];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>|null  $changes
     */
    public function recordActivity(string $action, ?array $changes = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => static::class,
            'subject_id' => $this->getKey(),
            'subject_label' => $this->activityLabel(),
            'changes' => $changes,
            'ip_address' => request()->ip(),
        ]);
    }
}
