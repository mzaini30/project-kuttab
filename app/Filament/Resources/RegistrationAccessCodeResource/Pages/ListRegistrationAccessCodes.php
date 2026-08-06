<?php

namespace App\Filament\Resources\RegistrationAccessCodeResource\Pages;

use App\Filament\Resources\RegistrationAccessCodeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRegistrationAccessCodes extends ListRecords
{
    protected static string $resource = RegistrationAccessCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
