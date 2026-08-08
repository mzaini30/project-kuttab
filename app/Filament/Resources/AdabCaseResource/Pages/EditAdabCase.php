<?php

namespace App\Filament\Resources\AdabCaseResource\Pages;

use App\Filament\Resources\AdabCaseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAdabCase extends EditRecord
{
    protected static string $resource = AdabCaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
