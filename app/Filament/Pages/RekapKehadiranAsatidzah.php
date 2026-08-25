<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\TeacherAttendancePeriod;
use App\Services\TeacherAttendanceRecap;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;

/**
 * Rekap Kehadiran Asatidzah — satu baris per guru per siklus 26 s.d. 25,
 * lintas guru sekaligus. Beda dari Jurnal Kehadiran Asatidzah (satu lembar
 * per guru): halaman ini ringkasannya.
 *
 * Kolom dan angkanya datang dari {@see TeacherAttendanceRecap} supaya layar,
 * PDF, dan Excel tidak pernah berbeda.
 */
class RekapKehadiranAsatidzah extends Page
{
    use HasAccessControl;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $title = 'Rekap Kehadiran Asatidzah';

    protected static ?string $navigationLabel = 'Rekap Kehadiran Asatidzah';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.rekap-kehadiran-asatidzah';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'siklus' => TeacherAttendancePeriod::boundsFor(now())[0]->toDateString(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('siklus')
                    ->label('Siklus')
                    ->options(fn (): array => $this->cycleOptions())
                    ->native(false)
                    ->live(),
            ])
            ->statePath('data');
    }

    /**
     * Siklus 12 bulan terakhir, dari yang terbaru.
     *
     * @return array<string, string>
     */
    public function cycleOptions(): array
    {
        return app(TeacherAttendanceRecap::class)->cycleOptions();
    }

    /**
     * Rekap siklus terpilih — kolom, baris, dan jumlahnya.
     *
     * Disimpan sebentar selama satu permintaan: blade dan kedua tautan unduhan
     * sama-sama membacanya, dan tidak ada gunanya menghitung ulang tiap kali.
     *
     * @var array<string, mixed>|null
     */
    private ?array $rekapCache = null;

    /** @return array<string, mixed> */
    public function getRekapProperty(): array
    {
        $service = app(TeacherAttendanceRecap::class);

        return $this->rekapCache ??= $service->forCycle(
            $service->anchorFrom($this->data['siklus'] ?? null)
        );
    }

    public function getPrintUrlProperty(): string
    {
        return route('kehadiran-asatidzah.rekap', ['siklus' => $this->rekap['start']->toDateString()]);
    }

    /** Unduhan Excel untuk siklus yang sedang ditampilkan. */
    public function getExcelUrlProperty(): string
    {
        return route('kehadiran-asatidzah.rekap-excel', ['siklus' => $this->rekap['start']->toDateString()]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Rekap ini lintas guru sekaligus, jadi hanya untuk panel admin —
        // panel guru sudah punya jurnalnya sendiri di menu lain.
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
