<?php

namespace App\Filament\Resources\ScoreSheetResource\Pages;

use App\Filament\Resources\ScoreSheetResource;
use App\Models\ScoreSheet;
use App\Services\ScoreSheetPublisher;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditScoreSheet extends EditRecord
{
    protected static string $resource = ScoreSheetResource::class;

    /**
     * Santri rombel selalu ikut tertarik setelah lembar disimpan — termasuk
     * saat rombel diganti atau ada anggota baru di rombel yang sama.
     */
    protected function afterSave(): void
    {
        /** @var ScoreSheet $sheet */
        $sheet = $this->record;

        $added = $sheet->syncStudentsFromRombel();

        if ($added > 0) {
            Notification::make()
                ->title("{$added} santri baru ditarik dari rombel.")
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            // Empat cetakan sepadan sheet pada berkas Excel.
            Actions\ActionGroup::make([
                Actions\Action::make('cetakSikap')
                    ->label('Daftar Nilai Sikap')
                    ->icon('heroicon-o-printer')
                    ->url(fn (ScoreSheet $record): string => route('olah-nilai.sikap', $record))
                    ->openUrlInNewTab(),
                Actions\Action::make('cetakAkademik')
                    ->label('Daftar Nilai Akademik')
                    ->icon('heroicon-o-printer')
                    ->url(fn (ScoreSheet $record): string => route('olah-nilai.akademik', $record))
                    ->openUrlInNewTab(),
                Actions\Action::make('rekap')
                    ->label('Rekap Nilai')
                    ->icon('heroicon-o-printer')
                    ->url(fn (ScoreSheet $record): string => route('olah-nilai.rekap', $record))
                    ->openUrlInNewTab(),
                Actions\Action::make('raport')
                    ->label('Nilai Rapot')
                    ->icon('heroicon-o-document-text')
                    ->url(fn (ScoreSheet $record): string => route('olah-nilai.raport', $record))
                    ->openUrlInNewTab(),
            ])
                ->label('Cetak')
                ->icon('heroicon-o-printer')
                ->button()
                ->color('gray'),
            Actions\Action::make('publishMid')
                ->label('Salin Nilai MID ke Rapot MID')
                ->icon('heroicon-o-arrow-right-on-rectangle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Nilai MID Semester tiap santri (tanpa rumus) akan ditulis ke rapot MID pada mata pelajaran ini. Nilai yang sudah ada akan ditimpa.')
                ->action(function (ScoreSheet $record): void {
                    $count = app(ScoreSheetPublisher::class)->publish($record, 'mid');

                    Notification::make()
                        ->title($count > 0
                            ? "Nilai MID {$count} santri disalin ke Rapot MID."
                            : 'Belum ada nilai MID yang bisa disalin.')
                        ->color($count > 0 ? 'success' : 'warning')
                        ->send();
                }),
            Actions\Action::make('publish')
                ->label('Salin ke Rapot Semester')
                ->icon('heroicon-o-arrow-right-on-rectangle')
                ->color('warning')
                ->requiresConfirmation()
                ->modalDescription('Nilai rapot & deskripsi tiap santri akan ditulis ke rapot semester pada mata pelajaran ini. Nilai yang sudah ada akan ditimpa.')
                ->action(function (ScoreSheet $record): void {
                    $count = app(ScoreSheetPublisher::class)->publish($record);

                    Notification::make()
                        ->title($count > 0
                            ? "Nilai {$count} santri disalin ke Rapot Akademik."
                            : 'Belum ada nilai rapot yang bisa disalin.')
                        ->color($count > 0 ? 'success' : 'warning')
                        ->send();
                }),
            Actions\DeleteAction::make(),
        ];
    }
}
