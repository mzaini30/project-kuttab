<?php

namespace App\Filament\Resources\BboActivityResource\Pages;

use App\Filament\Resources\BboActivityResource;
use App\Models\BboActivity;
use Filament\Resources\Pages\CreateRecord;

class CreateBboActivity extends CreateRecord
{
    protected static string $resource = BboActivityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tutor_id'] ??= auth()->id();

        return $data;
    }

    /**
     * Baris laporan langsung disiapkan untuk seluruh santri rombel, supaya
     * guru tinggal menunggu setoran tanpa menambah satu per satu.
     */
    protected function afterCreate(): void
    {
        /** @var BboActivity $activity */
        $activity = $this->record;

        $activity->prepareReports();
    }
}
