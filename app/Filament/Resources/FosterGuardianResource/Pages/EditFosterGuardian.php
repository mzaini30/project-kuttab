<?php

namespace App\Filament\Resources\FosterGuardianResource\Pages;

use App\Filament\Resources\FosterGuardianResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFosterGuardian extends EditRecord
{
    protected static string $resource = FosterGuardianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
