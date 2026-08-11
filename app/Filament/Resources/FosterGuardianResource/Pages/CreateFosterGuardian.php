<?php

namespace App\Filament\Resources\FosterGuardianResource\Pages;

use App\Filament\Resources\FosterGuardianResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFosterGuardian extends CreateRecord
{
    protected static string $resource = FosterGuardianResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
