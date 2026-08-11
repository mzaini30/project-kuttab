<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Models\Role;
use App\Services\AccessControl;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    protected array $pendingPermissions = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Izin tersimpan di tabel terpisah, jadi dikeluarkan dulu dari data
        // yang akan diisikan ke kolom tabel roles.
        $this->pendingPermissions = RoleResource::flattenPermissions($data['permissions'] ?? []);
        unset($data['permissions']);

        // Peran baru selalu peran tambahan; yang bawaan hanya dari migrasi.
        $data['is_system'] = false;

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var Role $role */
        $role = $this->record;

        $role->syncPermissions($this->pendingPermissions);

        app(AccessControl::class)->forget();
    }
}
