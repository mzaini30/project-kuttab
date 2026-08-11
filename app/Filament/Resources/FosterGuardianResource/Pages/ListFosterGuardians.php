<?php

namespace App\Filament\Resources\FosterGuardianResource\Pages;

use App\Filament\Resources\FosterGuardianResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFosterGuardians extends ListRecords
{
    protected static string $resource = FosterGuardianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
