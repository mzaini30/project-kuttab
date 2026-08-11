<?php

namespace App\Filament\Resources\BboActivityResource\Pages;

use App\Filament\Resources\BboActivityResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBboActivities extends ListRecords
{
    protected static string $resource = BboActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Buat Kegiatan BBO'),
        ];
    }
}
