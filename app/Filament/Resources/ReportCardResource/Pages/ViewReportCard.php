<?php

namespace App\Filament\Resources\ReportCardResource\Pages;

use App\Filament\Resources\ReportCardResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewReportCard extends ViewRecord
{
    protected static string $resource = ReportCardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn (): bool => ReportCardResource::canEdit($this->getRecord())),
        ];
    }
}
