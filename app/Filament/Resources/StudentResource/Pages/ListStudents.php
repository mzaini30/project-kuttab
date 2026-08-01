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
                ->modalDescription('Dua bentuk berkas diterima. (1) Tabel datar: satu baris per santri, dengan baris kepala bernama — mis. No | Nama Lengkap | Kampus | Jenis Kelamin | Kelas. Yang wajib hanya kolom nama. (2) Daftar hadir: berkas "DAFTAR HADIR SANTRI ....xlsx", satu sheet per rombel, dan santrinya langsung ditautkan ke rombel. Santri yang sudah ada dipakai ulang, jadi berkas yang sama aman diimpor berulang.')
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
                        ->helperText('Dipakai bila berkas tidak punya kolom kampus, atau nama kampusnya belum terdaftar.'),
                    Forms\Components\TextInput::make('academic_year')
                        ->label('Tahun Ajaran')
                        ->placeholder('Ikuti berkas')
                        ->maxLength(20)
                        ->helperText('Hanya untuk berkas daftar hadir. Kosongkan untuk memakai tahun ajaran yang tertulis pada tiap sheet.'),
                    Forms\Components\Toggle::make('buat_rombel')
                        ->label('Buat rombel yang belum ada')
                        ->default(true)
                        ->helperText('Hanya untuk berkas daftar hadir. Bila dimatikan, sheet yang rombelnya belum ada akan dilewati.'),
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
            if ($sheet['label'] === null) {
                continue;
            }

            $rincian = ["{$sheet['created']} baru"];

            // Hanya sebut yang benar-benar terjadi, agar ringkasannya pendek.
            foreach (['linked' => 'ditautkan', 'updated' => 'dilengkapi', 'skipped' => 'sudah ada'] as $kunci => $label) {
                if ($sheet[$kunci] > 0) {
                    $rincian[] = "{$sheet[$kunci]} {$label}";
                }
            }

            $baris[] = "• {$sheet['label']}: ".implode(', ', $rincian);
        }

        $tersentuh = $summary['students_created'] + $summary['students_linked'] + $summary['students_updated'];

        $judul = $summary['students_created'] > 0
            ? "{$summary['students_created']} santri baru diimpor."
            : ($tersentuh > 0 ? 'Data santri diperbarui.' : 'Tidak ada santri baru yang diimpor.');

        Notification::make()
            ->title($judul)
            ->body(implode("\n", array_merge($baris, $summary['warnings'])))
            ->color($tersentuh > 0 ? 'success' : 'warning')
            ->persistent()
            ->send();
    }
}
