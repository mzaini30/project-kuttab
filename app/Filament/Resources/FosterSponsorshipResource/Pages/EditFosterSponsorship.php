<?php

namespace App\Filament\Resources\FosterSponsorshipResource\Pages;

use App\Filament\Resources\FosterSponsorshipResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFosterSponsorship extends EditRecord
{
    protected static string $resource = FosterSponsorshipResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
