<?php

namespace App\Filament\Resources\ScoreSheetResource\Pages;

use App\Filament\Resources\ScoreSheetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListScoreSheets extends ListRecords
{
    protected static string $resource = ScoreSheetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Lembar Nilai Baru'),
        ];
    }
}
