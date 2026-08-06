<?php

namespace App\Filament\Resources\RegistrationAccessCodeResource\Pages;

use App\Filament\Resources\RegistrationAccessCodeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRegistrationAccessCode extends EditRecord
{
    protected static string $resource = RegistrationAccessCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
