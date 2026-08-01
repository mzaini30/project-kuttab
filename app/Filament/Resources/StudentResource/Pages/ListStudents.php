<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use App\Models\Campus;
use App\Services\StudentImporter;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('imporExcel')
                ->label('Impor Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->modalHeading('Impor Daftar Santri dari Excel')
                ->modalDescription('Berkas "DAFTAR HADIR SANTRI ....xlsx": satu sheet per rombel, nama santri pada kolom NAMA. Santri dan rombel yang sudah ada dipakai ulang, jadi berkas yang sama aman diimpor berulang.')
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
                        ->directory('impor-santri'),
                    Forms\Components\Select::make('campus_id')
                        ->label('Kampus')
                        ->options(fn (): array => Campus::orderBy('name')->pluck('name', 'id')->all())
                        ->required()
                        ->searchable()
                        ->helperText('Kampus tidak tercantum di dalam berkas, jadi harus dipilih di sini.'),
                    Forms\Components\TextInput::make('academic_year')
                        ->label('Tahun Ajaran')
                        ->placeholder('Ikuti berkas')
                        ->maxLength(20)
                        ->helperText('Kosongkan untuk memakai tahun ajaran yang tertulis pada tiap sheet.'),
                    Forms\Components\Toggle::make('buat_rombel')
                        ->label('Buat rombel yang belum ada')
                        ->default(true)
                        ->helperText('Bila dimatikan, sheet yang rombelnya belum ada akan dilewati.'),
                ])
                ->action(fn (array $data) => $this->impor($data)),
            Actions\CreateAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function impor(array $data): void
    {
        $campus = Campus::find($data['campus_id'] ?? null);

        if (! $campus) {
            Notification::make()->title('Kampus tidak ditemukan.')->danger()->send();

            return;
        }

        // FileUpload menyerahkan berkas sebagai array berisi satu unggahan.
        $stored = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

        try {
            $summary = app(StudentImporter::class)->import(
                Storage::disk('local')->path($stored),
                $campus,
                filled($data['academic_year'] ?? null) ? trim($data['academic_year']) : null,
                (bool) ($data['buat_rombel'] ?? true),
            );
        } catch (Throwable $e) {
            Notification::make()
                ->title('Berkas gagal dibaca.')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        } finally {
            // Unggahan memuat nama santri; tidak ada gunanya mengendap di server.
            Storage::disk('local')->delete($stored);
        }

        $this->laporkan($summary);
    }

    /**
     * @param  array<string, mixed>  $summary
     */
    protected function laporkan(array $summary): void
    {
        $baris = [];

        foreach ($summary['sheets'] as $sheet) {
            if ($sheet['rombel'] === null) {
                continue;
            }

            $baris[] = "• {$sheet['rombel']}: {$sheet['created']} santri baru, {$sheet['linked']} ditautkan"
                .($sheet['skipped'] > 0 ? ", {$sheet['skipped']} sudah tertaut" : '');
        }

        $berhasil = $summary['students_created'] > 0 || $summary['students_linked'] > 0;

        Notification::make()
            ->title($berhasil
                ? "{$summary['students_created']} santri baru, {$summary['students_linked']} ditautkan ke rombel."
                : 'Tidak ada santri baru yang diimpor.')
            ->body(implode("\n", array_merge($baris, $summary['warnings'])))
            ->color($berhasil ? 'success' : 'warning')
            ->persistent()
            ->send();
    }
}
