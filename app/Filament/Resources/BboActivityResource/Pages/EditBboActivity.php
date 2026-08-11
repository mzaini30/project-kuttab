<?php

namespace App\Filament\Resources\BboActivityResource\Pages;

use App\Filament\Resources\BboActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBboActivity extends EditRecord
{
    protected static string $resource = BboActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
