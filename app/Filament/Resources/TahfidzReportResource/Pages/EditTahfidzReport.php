<?php

namespace App\Filament\Resources\TahfidzReportResource\Pages;

use App\Filament\Resources\TahfidzReportResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTahfidzReport extends EditRecord
{
    protected static string $resource = TahfidzReportResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
