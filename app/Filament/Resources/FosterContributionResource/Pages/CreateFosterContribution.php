<?php

namespace App\Filament\Resources\FosterContributionResource\Pages;

use App\Filament\Resources\FosterContributionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFosterContribution extends CreateRecord
{
    protected static string $resource = FosterContributionResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] ??= auth()->id();

        return $data;
    }
}
