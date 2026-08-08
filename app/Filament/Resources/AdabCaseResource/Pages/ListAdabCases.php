<?php

namespace App\Filament\Resources\AdabCaseResource\Pages;

use App\Filament\Resources\AdabCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAdabCases extends ListRecords
{
    protected static string $resource = AdabCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Buka Berkas Pembinaan'),
        ];
    }
}
