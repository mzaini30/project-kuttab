<?php

namespace App\Filament\Resources\QuranClassResource\Pages;

use App\Filament\Resources\QuranClassResource;
use Filament\Resources\Pages\CreateRecord;

class CreateQuranClass extends CreateRecord
{
    protected static string $resource = QuranClassResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
