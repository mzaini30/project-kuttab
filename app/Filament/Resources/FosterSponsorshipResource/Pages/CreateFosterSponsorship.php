<?php

namespace App\Filament\Resources\FosterSponsorshipResource\Pages;

use App\Filament\Resources\FosterSponsorshipResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFosterSponsorship extends CreateRecord
{
    protected static string $resource = FosterSponsorshipResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
