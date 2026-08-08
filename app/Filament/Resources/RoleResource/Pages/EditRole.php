<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use App\Models\Role;
use App\Services\AccessControl;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    /** @var array<int, string> */
    protected array $pendingPermissions = [];

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->visible(fn (Role $record): bool => ! $record->is_system),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Role $role */
        $role = $this->record;

        $data['permissions'] = RoleResource::groupPermissions($role->permissionKeys());

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->pendingPermissions = RoleResource::flattenPermissions($data['permissions'] ?? []);
        unset($data['permissions']);

        /** @var Role $role */
        $role = $this->record;

        // Peran bawaan dipakai pengecekan di dalam kode — kode & status
        // bawaannya dikunci walau formulirnya diakali.
        if ($role->is_system) {
            $data['key'] = $role->key;
        }

        unset($data['is_system']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Role $role */
        $role = $this->record;

        // Super admin tidak pernah membaca tabel izin; jangan simpan apa pun
        // untuknya supaya tidak menimbulkan kesan aksesnya bisa dibatasi.
        if (! $role->isSuperAdmin()) {
            $role->syncPermissions($this->pendingPermissions);
        }

        app(AccessControl::class)->forget();
    }
}
