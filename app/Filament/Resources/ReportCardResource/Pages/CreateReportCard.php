<?php

namespace App\Filament\Resources\ReportCardResource\Pages;

use App\Filament\Resources\ReportCardResource;
use Filament\Resources\Pages\CreateRecord;

class CreateReportCard extends CreateRecord
{
    protected static string $resource = ReportCardResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
