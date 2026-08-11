<?php

namespace App\Filament\Resources\CaseBookResource\Pages;

use App\Filament\Resources\CaseBookResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCaseBook extends CreateRecord
{
    protected static string $resource = CaseBookResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['reported_by'] ??= auth()->id();

        return $data;
    }
}
