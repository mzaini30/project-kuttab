<?php

namespace App\Filament\Resources\RegistrationAccessCodeResource\Pages;

use App\Filament\Resources\RegistrationAccessCodeResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRegistrationAccessCode extends CreateRecord
{
    protected static string $resource = RegistrationAccessCodeResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
