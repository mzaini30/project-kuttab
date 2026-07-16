<?php

namespace App\Filament\Resources\TahfidzReportResource\Pages;

use App\Filament\Resources\TahfidzReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTahfidzReport extends ViewRecord
{
    protected static string $resource = TahfidzReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn (): bool => TahfidzReportResource::canEdit($this->getRecord())),
        ];
    }
}
