<?php

namespace App\Filament\Resources\QuranCurriculumResource\Pages;

use App\Filament\Resources\QuranCurriculumResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditQuranCurriculum extends EditRecord
{
    protected static string $resource = QuranCurriculumResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
