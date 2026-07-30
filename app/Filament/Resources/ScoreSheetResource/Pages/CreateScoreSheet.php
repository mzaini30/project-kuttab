<?php

namespace App\Filament\Resources\ScoreSheetResource\Pages;

use App\Filament\Resources\ScoreSheetResource;
use App\Models\ScoreSheet;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateScoreSheet extends CreateRecord
{
    protected static string $resource = ScoreSheetResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] ??= auth()->id();
        $data['tutor_id'] ??= auth()->id();

        return $data;
    }

    /**
     * Isi daftar santri otomatis dari rombel yang dipilih, agar guru
     * langsung bisa menilai tanpa menambahkan santri satu per satu.
     */
    protected function afterCreate(): void
    {
        /** @var ScoreSheet $sheet */
        $sheet = $this->record;

        $added = $sheet->syncStudentsFromRombel();

        if ($added > 0) {
            Notification::make()
                ->title("{$added} santri ditarik dari rombel.")
                ->success()
                ->send();
        }
    }

    protected function getRedirectUrl(): string
    {
        // Langsung ke halaman edit agar tabel nilai santri bisa diisi.
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
