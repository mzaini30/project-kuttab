<?php

namespace App\Filament\Resources\AcademicCalendarEventResource\Pages;

use App\Filament\Resources\AcademicCalendarEventResource;
use App\Services\AcademicCalendarImporter;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;

class ListAcademicCalendarEvents extends ListRecords
{
    protected static string $resource = AcademicCalendarEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('imporExcel')
                ->label('Impor Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Impor Kalender Pendidikan dari Excel')
                ->modalDescription('Memakai berkas "Template Import Kalender Pendidikan". Sheet yang dibaca adalah yang punya kolom NAMA KEGIATAN dan TANGGAL MULAI — sheet petunjuk terlewati dengan sendirinya. Kegiatan dikenali lewat KODE KEGIATAN dalam satu tahun pendidikan, jadi berkas yang sama aman diimpor berulang: yang sudah ada diperbarui, bukan digandakan.')
                ->modalSubmitActionLabel('Impor')
                ->form([
                    Forms\Components\FileUpload::make('berkas')
                        ->label('Berkas Excel')
                        ->required()
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->helperText('Format .xlsx.')
                        ->disk('local')
                        ->directory('impor-kalender'),
                    Forms\Components\TextInput::make('academic_year')
                        ->label('Tahun Pendidikan')
                        ->placeholder('2026/2027')
                        ->required()
                        ->maxLength(20)
                        ->default(fn (): string => now()->month >= 7
                            ? now()->year.'/'.(now()->year + 1)
                            : (now()->year - 1).'/'.now()->year)
                        ->helperText('Templatenya tidak memuat tahun pendidikan pada tiap baris, jadi ditentukan di sini.'),
                ])
                ->action(function (array $data, AcademicCalendarImporter $importer): void {
                    $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];
                    $path = Storage::disk('local')->path($berkas);

                    try {
                        $hasil = $importer->import($path, $data['academic_year'], auth()->id());
                    } finally {
                        // Unggahan tidak perlu disimpan setelah terbaca — juga
                        // saat berkasnya ternyata rusak dan pembacaannya gagal,
                        // supaya tidak menumpuk di storage tanpa ada yang tahu.
                        Storage::disk('local')->delete($berkas);
                    }

                    $catatan = $hasil['catatan'];
                    $ringkas = array_slice($catatan, 0, 5);

                    if (count($catatan) > 5) {
                        $ringkas[] = '…dan '.(count($catatan) - 5).' catatan lain.';
                    }

                    Notification::make()
                        ->title("Impor selesai: {$hasil['dibuat']} kegiatan baru, {$hasil['diperbarui']} diperbarui.")
                        ->body($ringkas === [] ? null : implode("\n", $ringkas))
                        ->color($hasil['dilewati'] > 0 ? 'warning' : 'success')
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
