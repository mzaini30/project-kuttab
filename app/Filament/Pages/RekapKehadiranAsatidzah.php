<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\TeacherAttendancePeriod;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Rekap Kehadiran Asatidzah — satu baris per guru per siklus 26 s.d. 25,
 * lintas guru sekaligus. Beda dari Jurnal Kehadiran Asatidzah (satu lembar
 * per guru): halaman ini ringkasannya.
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
        $current = TeacherAttendancePeriod::boundsFor(now())[0];
        $options = [];

        foreach (range(0, 11) as $offset) {
            [$start, $end] = TeacherAttendancePeriod::boundsFor($current->copy()->subMonthsNoOverflow($offset));
            $options[$start->toDateString()] = $start->translatedFormat('j M').' – '.$end->translatedFormat('j M Y');
        }

        return $options;
    }

    /**
     * Baris rekap siklus terpilih — satu per guru.
     *
     * @return array{start: Carbon, end: Carbon, periods: Collection<int, TeacherAttendancePeriod>}
     */
    public function getRekapProperty(): array
    {
        $anchor = $this->data['siklus'] ?? null;
        [$start, $end] = TeacherAttendancePeriod::boundsFor($anchor ? Carbon::parse($anchor) : now());

        $periods = TeacherAttendancePeriod::query()
            ->whereDate('period_start', $start->toDateString())
            ->with(['user', 'days'])
            ->get()
            ->sortBy(fn (TeacherAttendancePeriod $period): string => $period->user?->name ?? '')
            ->values();

        return ['start' => $start, 'end' => $end, 'periods' => $periods];
    }

    public function getPrintUrlProperty(): string
    {
        return route('kehadiran-asatidzah.rekap', ['siklus' => $this->rekap['start']->toDateString()]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Rekap ini lintas guru sekaligus, jadi hanya untuk panel admin —
        // panel guru sudah punya jurnalnya sendiri di menu lain.
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
