<?php

namespace App\Filament\Resources\MonthlyTargetResource\Pages;

use App\Filament\Resources\MonthlyTargetResource;
use App\Models\MonthlyTarget;
use Filament\Resources\Pages\CreateRecord;

class CreateMonthlyTarget extends CreateRecord
{
    protected static string $resource = MonthlyTargetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();

        return $data;
    }

    /**
     * Baris capaian langsung disiapkan untuk seluruh santri halaqah, supaya
     * guru tinggal mengisi tanpa menambah satu per satu.
     */
    protected function afterCreate(): void
    {
        /** @var MonthlyTarget $target */
        $target = $this->record;

        $target->prepareAchievements();
    }
}
