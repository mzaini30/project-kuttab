<?php

namespace App\Filament\Resources\CaseBookResource\Pages;

use App\Filament\Resources\CaseBookResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCaseBooks extends ListRecords
{
    protected static string $resource = CaseBookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Catat Kejadian'),
        ];
    }
}
