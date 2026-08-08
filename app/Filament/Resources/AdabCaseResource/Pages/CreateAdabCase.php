<?php

namespace App\Filament\Resources\AdabCaseResource\Pages;

use App\Filament\Resources\AdabCaseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAdabCase extends CreateRecord
{
    protected static string $resource = AdabCaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['reported_by'] ??= auth()->id();

        return $data;
    }
}
