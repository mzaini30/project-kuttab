<?php

namespace App\Filament\Concerns;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

/**
 * Utilitas scoping data per panel Filament.
 *
 * - Panel "admin"  : super_admin melihat seluruh data (tanpa scoping).
 * - Panel "guru"   : tutor hanya melihat/mengelola datanya sendiri.
 * - Panel "ortu"   : orang tua hanya melihat data anaknya (read-only).
 *
 * Resource yang memakai trait ini tetap harus meng-override getEloquentQuery()
 * dengan kolom relasi yang sesuai (mis. tutor_id / student_id), memanggil
 * self::currentPanelId() untuk menentukan cabang scoping.
 */
trait PanelScoped
{
    // Hak Akses per peran ikut terbawa ke seluruh resource yang memakai
    // trait ini; yang belum memakainya menyertakan HasAccessControl langsung.
    use HasAccessControl;

    protected static function currentPanelId(): ?string
    {
        return Filament::getCurrentPanel()?->getId();
    }

    protected static function isOrtuPanel(): bool
    {
        return static::currentPanelId() === 'ortu';
    }

    protected static function isGuruPanel(): bool
    {
        return static::currentPanelId() === 'guru';
    }

    // Panel ortu bersifat read-only.
    public static function canCreate(): bool
    {
        return ! static::isOrtuPanel();
    }

    public static function canEdit(Model $record): bool
    {
        return ! static::isOrtuPanel();
    }

    public static function canDelete(Model $record): bool
    {
        return ! static::isOrtuPanel();
    }

    public static function canDeleteAny(): bool
    {
        return ! static::isOrtuPanel();
    }
}
