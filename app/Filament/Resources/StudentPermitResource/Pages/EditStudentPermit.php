<?php

namespace App\Filament\Resources\StudentPermitResource\Pages;

use App\Filament\Resources\StudentPermitResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditStudentPermit extends EditRecord
{
    protected static string $resource = StudentPermitResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Status dinaikkan lewat form, bukan lewat tombol Setujui — lengkapi
        // jejak keputusannya supaya kolom "Diputuskan Oleh" tidak kosong.
        if (($data['status'] ?? null) === 'disetujui') {
            $data['approved_by'] ??= auth()->id();
            $data['approved_at'] ??= now();
        }

        return $data;
    }
}
