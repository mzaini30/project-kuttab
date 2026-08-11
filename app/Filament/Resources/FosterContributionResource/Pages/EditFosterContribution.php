<?php

namespace App\Filament\Resources\FosterContributionResource\Pages;

use App\Filament\Resources\FosterContributionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFosterContribution extends EditRecord
{
    protected static string $resource = FosterContributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
