<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Penanda pencatat: santri yang belum masuk rombel tetap terlihat oleh
        // guru yang mencatatnya (lihat StudentResource::getEloquentQuery).
        $data['created_by'] ??= auth()->id();

        return $data;
    }
}
