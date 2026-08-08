<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Services\AttendanceRecap;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Daftar Hadir Santri — matriks nama × tanggal per rombel per bulan.
 *
 * Seluruh isinya turunan dari presensi jurnal; halaman ini tidak menyimpan
 * apa pun. Padanan berkas "DAFTAR HADIR SANTRI ....xlsx".
 */
class DaftarHadir extends Page
{
    use HasAccessControl;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $title = 'Daftar Hadir Santri';

    protected static ?string $navigationLabel = 'Daftar Hadir Santri';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.daftar-hadir';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'rombel_id' => $this->rombelOptions()->keys()->first(),
            'month' => now()->format('Y-m'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('rombel_id')
                    ->label('Rombel / Kelas')
                    ->options(fn (): array => $this->rombelOptions()->all())
                    ->searchable()
                    ->live(),
                Forms\Components\Select::make('month')
                    ->label('Bulan')
                    ->options(fn (): array => $this->monthOptions())
                    ->native(false)
                    ->live(),
            ])
            ->statePath('data')
            ->columns(2);
    }

    /**
     * Rombel yang boleh dilihat: seluruhnya bagi super admin, hanya yang
     * diampu bagi guru.
     *
     * @return Collection<int, string>
     */
    public function rombelOptions(): Collection
    {
        $user = auth()->user();

        return Rombel::query()
            ->when(
                $user && ! $user->isSuperAdmin(),
                fn ($query) => $query->whereIn(
                    'id',
                    ScoreSheet::query()->where('tutor_id', $user->id)->select('rombel_id')
                )
            )
            ->orderBy('academic_year', 'desc')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    /**
     * Bulan sepanjang tahun ajaran rombel terpilih (Juli s.d. Juni).
     *
     * @return array<string, string>
     */
    public function monthOptions(): array
    {
        $year = $this->rombel()?->academic_year;
        $start = $year
            ? Carbon::create((int) explode('/', $year)[0], 7, 1)
            : now()->startOfYear();

        $options = [];

        foreach (range(0, 11) as $offset) {
            $month = $start->copy()->addMonths($offset);
            $options[$month->format('Y-m')] = $month->translatedFormat('F Y');
        }

        return $options;
    }

    public function rombel(): ?Rombel
    {
        $id = $this->data['rombel_id'] ?? null;

        return $id ? Rombel::find($id) : null;
    }

    /**
     * Rekap bulan terpilih, atau null bila rombel/bulan belum dipilih.
     *
     * @return array<string, mixed>|null
     */
    public function getRekapProperty(): ?array
    {
        $rombel = $this->rombel();
        $month = $this->data['month'] ?? null;

        if (! $rombel || ! $month) {
            return null;
        }

        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();

        $recap = app(AttendanceRecap::class)->forRombel($rombel, $start, $start->copy()->endOfMonth());

        return $recap + [
            'rombel' => $rombel,
            'start' => $start,
            'days' => $start->daysInMonth,
        ];
    }

    /** Tautan cetak untuk pilihan saat ini. */
    public function getPrintUrlProperty(): ?string
    {
        $rombel = $this->rombel();

        return $rombel
            ? route('daftar-hadir.cetak', [$rombel, 'bulan' => $this->data['month'] ?? now()->format('Y-m')])
            : null;
    }

    public static function shouldRegisterNavigation(): bool
    {
        // Panel ortu hanya melihat data anaknya sendiri — matriks sekelas
        // tidak pada tempatnya di sana.
        return Filament::getCurrentPanel()?->getId() !== 'ortu';
    }
}
