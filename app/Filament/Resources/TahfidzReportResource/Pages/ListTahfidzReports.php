<?php

namespace App\Filament\Resources\TahfidzReportResource\Pages;

use App\Filament\Resources\TahfidzReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTahfidzReports extends ListRecords
{
    protected static string $resource = TahfidzReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
