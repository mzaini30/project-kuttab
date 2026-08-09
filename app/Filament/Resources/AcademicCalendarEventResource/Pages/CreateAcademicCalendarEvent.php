<?php

namespace App\Filament\Resources\AcademicCalendarEventResource\Pages;

use App\Filament\Resources\AcademicCalendarEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateAcademicCalendarEvent extends CreateRecord
{
    protected static string $resource = AcademicCalendarEventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
