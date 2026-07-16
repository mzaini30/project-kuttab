<?php

namespace App\Filament\Resources\TahfidzReportResource\Pages;

use App\Filament\Resources\TahfidzReportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTahfidzReport extends CreateRecord
{
    protected static string $resource = TahfidzReportResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
