<?php

namespace App\Filament\Resources\TahsinReportResource\Pages;

use App\Filament\Resources\TahsinReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewTahsinReport extends ViewRecord
{
    protected static string $resource = TahsinReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn (): bool => TahsinReportResource::canEdit($this->getRecord())),
        ];
    }
}
