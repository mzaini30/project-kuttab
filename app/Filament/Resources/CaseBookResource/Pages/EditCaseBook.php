<?php

namespace App\Filament\Resources\CaseBookResource\Pages;

use App\Filament\Resources\CaseBookResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCaseBook extends EditRecord
{
    protected static string $resource = CaseBookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
