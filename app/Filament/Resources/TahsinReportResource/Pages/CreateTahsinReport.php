<?php

namespace App\Filament\Resources\TahsinReportResource\Pages;

use App\Filament\Resources\TahsinReportResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTahsinReport extends CreateRecord
{
    protected static string $resource = TahsinReportResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }
}
