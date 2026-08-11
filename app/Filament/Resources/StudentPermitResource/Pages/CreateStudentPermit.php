<?php

namespace App\Filament\Resources\StudentPermitResource\Pages;

use App\Filament\Resources\StudentPermitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudentPermit extends CreateRecord
{
    protected static string $resource = StudentPermitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['submitted_by'] ??= auth()->id();

        // Dibuat langsung dengan status disetujui (mis. admin mencatat surat
        // yang sudah diteken) — jejak pemutusnya tetap harus terisi.
        if (($data['status'] ?? null) === 'disetujui') {
            $data['approved_by'] ??= auth()->id();
            $data['approved_at'] ??= now();
        }

        return $data;
    }
}
