<?php

namespace App\Filament\Resources\FosterContributionResource\Pages;

use App\Filament\Resources\FosterContributionResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFosterContributions extends ListRecords
{
    protected static string $resource = FosterContributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Catat Setoran'),
        ];
    }
}
