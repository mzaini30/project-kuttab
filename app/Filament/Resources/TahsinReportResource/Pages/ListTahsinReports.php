<?php

namespace App\Filament\Resources\TahsinReportResource\Pages;

use App\Filament\Resources\TahsinReportResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTahsinReports extends ListRecords
{
    protected static string $resource = TahsinReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
