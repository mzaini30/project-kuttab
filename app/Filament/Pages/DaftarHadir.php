<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Services\AccessControl;
use App\Services\AttendanceRecap;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Daftar Hadir Santri — input rekap ketidakhadiran semester (Sakit, Izin,
 * Alpha) per rombel tanpa pagination, serta matriks presensi bulanan dari
 * jurnal pertemuan.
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

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * Isian ketidakhadiran semester per rombel & santri:
     * [rombel_id => [student_id => ['sick_days' => int, 'permit_days' => int, 'absent_days' => int]]].
     *
     * @var array<int, array<int, array<string, int|string|null>>>
     */
    public array $absensi = [];

    public function mount(): void
    {
        $this->form->fill([
            'rombel_id' => $this->rombelOptions()->keys()->first(),
            'semester' => now()->month >= 7 ? 1 : 2,
            'month' => now()->format('Y-m'),
        ]);

        $this->loadAbsensi();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap'])
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadAbsensi()),
                Forms\Components\Select::make('month')
                    ->label('Bulan (Matriks Jurnal)')
                    ->options(fn (): array => $this->monthOptions())
                    ->live(),
            ])
            ->statePath('data')
            ->columns(2);
    }

    /** Pindah ke rombel lain dari navbar rombel di kiri. */
    public function pilihRombel(int $rombelId): void
    {
        if (! $this->rombelOptions()->has($rombelId)) {
            return;
        }

        $this->data['rombel_id'] = $rombelId;
        $this->loadAbsensi();
    }

    /**
     * Rombel yang boleh diakses: seluruhnya bagi pengelola panel admin yang
     * berizin; bagi guru, rombel yang dipegang (wali/pendamping/pengampu).
     *
     * @return Collection<int, string>
     */
    public function rombelOptions(): Collection
    {
        $user = auth()->user();
        $canViewAll = $user && app(AccessControl::class)->grantsAdminMenu(static::getSlug(), $user);

        return Rombel::query()
            ->when(
                $user && ! $canViewAll,
                fn ($query) => $query->whereIn('id', $user->handledRombelIds())
            )
            ->ordered()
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

        return $id && $this->rombelOptions()->has($id) ? Rombel::find($id) : null;
    }

    /**
     * Daftar seluruh rombel yang berhak diakses lengkap dengan jumlah santri
     * untuk navbar rombel di sisi kiri.
     *
     * @return Collection<int, Rombel>
     */
    public function getNavRombelsProperty(): Collection
    {
        $allowedIds = $this->rombelOptions()->keys();

        if ($allowedIds->isEmpty()) {
            return collect();
        }

        return Rombel::query()
            ->whereIn('id', $allowedIds)
            ->withCount('students')
            ->ordered()
            ->get();
    }

    /**
     * Rombel yang sedang aktif ditampilkan (satu rombel per tampilan agar
     * tidak menumpuk memanjang ke bawah).
     *
     * @return Collection<int, Rombel>
     */
    public function getRombelGroupsProperty(): Collection
    {
        $allowedIds = $this->rombelOptions()->keys();

        if ($allowedIds->isEmpty()) {
            return collect();
        }

        $selectedId = $this->data['rombel_id'] ?? $allowedIds->first();

        if (! $allowedIds->contains((int) $selectedId)) {
            $selectedId = $allowedIds->first();
        }

        return Rombel::query()
            ->whereKey((int) $selectedId)
            ->with('students')
            ->get();
    }

    /** Muat ulang isian sakit, izin, dan alpha dari rapot semester tersimpan. */
    public function loadAbsensi(): void
    {
        $this->absensi = [];
        $rombels = $this->rombelGroups;

        if ($rombels->isEmpty()) {
            return;
        }

        $semester = (int) ($this->data['semester'] ?? 1);
        $studentIds = $rombels->flatMap(fn (Rombel $r) => $r->students->pluck('id'))->unique()->values();
        $years = $rombels->pluck('academic_year')->unique()->values();

        $cards = ReportCard::query()
            ->where('type', 'semester')
            ->where('semester', $semester)
            ->whereIn('student_id', $studentIds)
            ->whereIn('academic_year', $years)
            ->get()
            ->keyBy(fn (ReportCard $c): string => "{$c->student_id}|{$c->academic_year}");

        foreach ($rombels as $rombel) {
            foreach ($rombel->students as $student) {
                $card = $cards->get("{$student->id}|{$rombel->academic_year}");

                $this->absensi[$rombel->id][$student->id] = [
                    'sick_days' => (int) ($card?->sick_days ?? 0),
                    'permit_days' => (int) ($card?->permit_days ?? 0),
                    'absent_days' => (int) ($card?->absent_days ?? 0),
                ];
            }
        }
    }

    /**
     * Hitung ulang angka sakit, izin, alpha dari presensi jurnal semester ini
     * untuk satu rombel dan masukkan ke form agar bisa ditinjau lalu disimpan.
     */
    public function hitungDariJurnal(int $rombelId): void
    {
        if (! $this->rombelOptions()->has($rombelId)) {
            return;
        }

        $rombel = Rombel::with('students')->find($rombelId);

        if (! $rombel) {
            return;
        }

        $semester = (int) ($this->data['semester'] ?? 1);
        $service = app(AttendanceRecap::class);
        [$from, $to] = $service->semesterRange($semester, (string) $rombel->academic_year);
        $recap = $service->forRombel($rombel, $from, $to);

        foreach ($rombel->students as $student) {
            $totals = $recap['totals'][$student->id] ?? ['sakit' => 0, 'izin' => 0, 'alpha' => 0];

            $this->absensi[$rombel->id][$student->id] = [
                'sick_days' => (int) $totals['sakit'],
                'permit_days' => (int) $totals['izin'],
                'absent_days' => (int) $totals['alpha'],
            ];
        }

        Notification::make()
            ->title("Rekap jurnal {$rombel->name} dimuat. Klik Simpan untuk menyimpan ke rapot.")
            ->info()
            ->send();
    }

    /**
     * Simpan input sakit, izin, dan alpha satu rombel ke rapot semester santri.
     */
    public function simpanAbsensi(int $rombelId): void
    {
        if (! $this->rombelOptions()->has($rombelId)) {
            return;
        }

        $rombel = Rombel::with('students')->find($rombelId);

        if (! $rombel) {
            return;
        }

        $this->validate([
            "absensi.{$rombelId}.*.sick_days" => ['nullable', 'integer', 'min:0', 'max:365'],
            "absensi.{$rombelId}.*.permit_days" => ['nullable', 'integer', 'min:0', 'max:365'],
            "absensi.{$rombelId}.*.absent_days" => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        $semester = (int) ($this->data['semester'] ?? 1);
        $rows = $this->absensi[$rombelId] ?? [];
        $saved = 0;

        foreach ($rombel->students as $student) {
            $input = $rows[$student->id] ?? [];
            $sick = max(0, (int) ($input['sick_days'] ?? 0));
            $permit = max(0, (int) ($input['permit_days'] ?? 0));
            $absent = max(0, (int) ($input['absent_days'] ?? 0));

            $card = ReportCard::firstOrNew([
                'student_id' => $student->id,
                'type' => 'semester',
                'semester' => $semester,
                'academic_year' => $rombel->academic_year,
            ]);

            if (! $card->exists && $sick === 0 && $permit === 0 && $absent === 0) {
                continue;
            }

            if (! $card->exists) {
                $card->created_by = auth()->id();
                $card->rombel_id = $rombel->id;
                $card->kuttab = $rombel->name; // level + paralel, sesuai nama rombel
                $card->homeroom_teacher_id = $rombel->homeroom_teacher_id;
            } elseif (! $card->rombel_id) {
                $card->rombel_id = $rombel->id;
            }

            $card->fill([
                'sick_days' => $sick,
                'permit_days' => $permit,
                'absent_days' => $absent,
            ])->save();

            $saved++;
        }

        $this->loadAbsensi();

        Notification::make()
            ->title("Daftar hadir semester {$rombel->name} ({$saved} santri) tersimpan.")
            ->success()
            ->send();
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
