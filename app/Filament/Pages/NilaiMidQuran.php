<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\Student;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Nilai MID Tahsin Tahfidz — isian Qur'an rapot MID Semester per rombel.
 *
 * Kuantitatif diisi bebas (mis. "UMMI Jilid 1 Hal 20", "Al Qori'ah"),
 * kualitatif dipilih dari Terlampaui / Tercapai / Belum Tercapai. Isian
 * disimpan pada rapot jenis MID santri; rapot dibuat bila belum ada.
 */
class NilaiMidQuran extends Page
{
    use HasAccessControl;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Rapot';

    protected static ?string $title = 'Nilai MID Tahsin Tahfidz';

    protected static ?string $navigationLabel = 'Nilai MID Tahsin Tahfidz';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.nilai-mid-quran';

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** @var array<int, array<string, ?string>> isian per santri, kunci = student_id */
    public array $nilai = [];

    public function mount(): void
    {
        $this->form->fill([
            'rombel_id' => $this->rombelOptions()->keys()->first(),
            'semester' => now()->month >= 7 ? 1 : 2,
        ]);

        $this->loadNilai();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('rombel_id')
                    ->label('Rombel / Kelas')
                    ->options(fn (): array => $this->rombelOptions()->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadNilai()),
                Forms\Components\Select::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap'])
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadNilai()),
            ])
            ->statePath('data')
            ->columns(2);
    }

    /**
     * Rombel yang boleh diisi: seluruhnya bagi super admin; bagi guru, rombel
     * yang dipegang (wali/pendamping/pengampu) dan rombel santri halaqahnya.
     *
     * @return Collection<int, string>
     */
    public function rombelOptions(): Collection
    {
        $user = auth()->user();

        return Rombel::query()
            ->when(
                $user && ! $user->isSuperAdmin(),
                fn ($query) => $query->where(fn ($q) => $q
                    ->whereIn('id', $user->handledRombelIds())
                    ->orWhereHas('students.quranClasses', fn ($h) => $h->where('teacher_id', $user->id)))
            )
            ->orderBy('academic_year', 'desc')
            ->orderBy('name')
            ->pluck('name', 'id');
    }

    public function rombel(): ?Rombel
    {
        $id = $this->data['rombel_id'] ?? null;

        // Hanya rombel yang boleh diisi pengguna ini.
        return $id && $this->rombelOptions()->has($id) ? Rombel::find($id) : null;
    }

    /** @return Collection<int, Student> */
    public function getStudentsProperty(): Collection
    {
        return $this->rombel()?->students()->get() ?? collect();
    }

    /** Isi ulang tabel dari rapot MID yang sudah tersimpan. */
    public function loadNilai(): void
    {
        $rombel = $this->rombel();
        $this->nilai = [];

        if (! $rombel) {
            return;
        }

        $cards = ReportCard::query()
            ->where('type', 'mid')
            ->where('semester', $this->data['semester'] ?? 1)
            ->where('academic_year', $rombel->academic_year)
            ->whereIn('student_id', $this->students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        foreach ($this->students as $student) {
            $card = $cards->get($student->id);

            $this->nilai[$student->id] = [
                'tahsin_kuantitatif' => $card?->tahsin_kuantitatif,
                'tahsin_kualitatif' => $card?->tahsin_kualitatif,
                'tahfidz_kuantitatif' => $card?->tahfidz_kuantitatif,
                'tahfidz_kualitatif' => $card?->tahfidz_kualitatif,
            ];
        }
    }

    public function simpan(): void
    {
        $rombel = $this->rombel();

        if (! $rombel) {
            return;
        }

        $this->validate([
            'nilai.*.tahsin_kuantitatif' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahfidz_kuantitatif' => ['nullable', 'string', 'max:255'],
            'nilai.*.tahsin_kualitatif' => ['nullable', Rule::in(ReportCard::QURAN_KUALITATIF)],
            'nilai.*.tahfidz_kualitatif' => ['nullable', Rule::in(ReportCard::QURAN_KUALITATIF)],
        ]);

        $studentIds = $this->students->pluck('id')->all();
        $saved = 0;

        foreach ($this->nilai as $studentId => $values) {
            if (! in_array((int) $studentId, $studentIds, true)) {
                continue;
            }

            $values = array_map(fn ($v) => filled($v) ? trim($v) : null, $values);

            $card = ReportCard::firstOrNew([
                'student_id' => $studentId,
                'type' => 'mid',
                'semester' => $this->data['semester'] ?? 1,
                'academic_year' => $rombel->academic_year,
            ]);

            // Santri tanpa isian tidak perlu dibuatkan rapot kosong.
            if (! $card->exists && array_filter($values) === []) {
                continue;
            }

            if (! $card->exists) {
                $card->created_by = auth()->id();
            }

            $card->rombel_id ??= $rombel->id;
            $card->fill($values)->save();
            $saved++;
        }

        Notification::make()
            ->title("Nilai MID Tahsin Tahfidz {$saved} santri tersimpan.")
            ->success()
            ->send();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'ortu';
    }
}
