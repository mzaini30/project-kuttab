<?php

namespace App\Filament\Resources\FosterSponsorshipResource\Pages;

use App\Filament\Resources\FosterSponsorshipResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFosterSponsorships extends ListRecords
{
    protected static string $resource = FosterSponsorshipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
