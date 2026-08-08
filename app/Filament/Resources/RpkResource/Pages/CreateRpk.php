<?php

namespace App\Filament\Resources\RpkResource\Pages;

use App\Filament\Resources\RpkResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRpk extends CreateRecord
{
    protected static string $resource = RpkResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();
        $data['tutor_id'] ??= auth()->id();

        return $data;
    }
}
