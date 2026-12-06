<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasAccessControl;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\Subject;
use App\Services\AccessControl;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/**
 * Deskripsi Nilai — input & cetak Deskripsi Hasil Belajar per mapel & rombel.
 *
 * Deskripsi disimpan pada kolom `grades.note` milik rapot jenis `semester`
 * tiap santri; rapot semester dibuat otomatis bila belum ada tanpa mengubah
 * nilai angka yang sudah tersimpan.
 */
class DeskripsiNilai extends Page
{
    use HasAccessControl;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Rapot';

    protected static ?string $title = 'Deskripsi Nilai';

    protected static ?string $navigationLabel = 'Deskripsi Nilai';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.deskripsi-nilai';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /** @var array<int, ?string> deskripsi capaian per santri, kunci = student_id */
    public array $deskripsi = [];

    /**
     * Ringkasan nilai & tautan rapot tiap santri untuk tampilan tabel.
     *
     * @var array<int, array{score: ?int, predikat: ?string, report_card_id: ?int}>
     */
    public array $ringkasan = [];

    public function mount(): void
    {
        $this->form->fill([
            'rombel_id' => $this->rombelOptions()->keys()->first(),
            'semester' => now()->month >= 7 ? 1 : 2,
            'subject_id' => $this->subjectOptions()->keys()->first(),
        ]);

        $this->loadDeskripsi();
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
                    ->afterStateUpdated(fn () => $this->loadDeskripsi()),
                Forms\Components\Select::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap'])
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadDeskripsi()),
                Forms\Components\Select::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->options(fn (): array => $this->subjectOptions()->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn () => $this->loadDeskripsi()),
            ])
            ->statePath('data')
            ->columns(3);
    }

    /**
     * Rombel yang boleh diisi: seluruhnya bagi pengelola panel admin yang
     * diberi izin menu ini; bagi guru, hanya rombel yang dipegang
     * (wali kelas, pendamping, atau pengampu mapel).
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
     * Daftar mata pelajaran terurut.
     *
     * @return Collection<int, string>
     */
    public function subjectOptions(): Collection
    {
        return Subject::query()
            ->ordered()
            ->pluck('name', 'id');
    }

    public function rombel(): ?Rombel
    {
        $id = $this->data['rombel_id'] ?? null;

        // Pastikan rombel memang termasuk yang boleh diakses pengguna ini.
        return $id && $this->rombelOptions()->has($id) ? Rombel::find($id) : null;
    }

    public function subject(): ?Subject
    {
        $id = $this->data['subject_id'] ?? null;

        return $id ? Subject::find($id) : null;
    }

    /** @return Collection<int, Student> */
    public function getStudentsProperty(): Collection
    {
        return $this->rombel()?->students()->get() ?? collect();
    }

    /**
     * Lembar Olah Nilai yang cocok dengan rombel, mapel, dan semester aktif
     * (dipakai untuk tombol bantu "Tarik dari Olah Nilai").
     */
    public function matchingScoreSheet(): ?ScoreSheet
    {
        $rombel = $this->rombel();
        $subject = $this->subject();

        if (! $rombel || ! $subject) {
            return null;
        }

        return ScoreSheet::query()
            ->where('rombel_id', $rombel->id)
            ->where('subject_id', $subject->id)
            ->where('semester', (int) ($this->data['semester'] ?? 1))
            ->where('academic_year', $rombel->academic_year)
            ->whereHas('rows', fn ($q) => $q->whereNotNull('description')->where('description', '!=', ''))
            ->latest('id')
            ->first();
    }

    /** Isi ulang tabel dari rapot semester yang sudah tersimpan. */
    public function loadDeskripsi(): void
    {
        $rombel = $this->rombel();
        $subject = $this->subject();
        $this->deskripsi = [];
        $this->ringkasan = [];

        if (! $rombel || ! $subject) {
            return;
        }

        $cards = ReportCard::query()
            ->where('type', 'semester')
            ->where('semester', (int) ($this->data['semester'] ?? 1))
            ->where('academic_year', $rombel->academic_year)
            ->whereIn('student_id', $this->students->pluck('id'))
            ->with(['grades' => fn ($q) => $q->where('subject_id', $subject->id)])
            ->get()
            ->keyBy('student_id');

        foreach ($this->students as $student) {
            /** @var ReportCard|null $card */
            $card = $cards->get($student->id);
            /** @var Grade|null $grade */
            $grade = $card?->grades->first();

            $this->deskripsi[$student->id] = $grade?->note;
            $this->ringkasan[$student->id] = [
                'score' => $grade?->score,
                'predikat' => $grade?->predikat,
                'report_card_id' => $card?->id,
            ];
        }
    }

    /**
     * Tarik deskripsi dari lembar Olah Nilai yang cocok untuk baris yang masih kosong.
     */
    public function tarikDariOlahNilai(): void
    {
        $sheet = $this->matchingScoreSheet();

        if (! $sheet) {
            Notification::make()
                ->title('Tidak ditemukan deskripsi pada lembar Olah Nilai untuk rombel dan mapel ini.')
                ->warning()
                ->send();

            return;
        }

        $rows = $sheet->rows()->get()->keyBy('student_id');
        $pulled = 0;

        foreach ($this->students as $student) {
            if (filled($this->deskripsi[$student->id] ?? null)) {
                continue;
            }

            $source = $rows->get($student->id)?->description;
            if (filled($source)) {
                $this->deskripsi[$student->id] = trim($source);
                $pulled++;
            }
        }

        Notification::make()
            ->title($pulled > 0
                ? "Berhasil menarik {$pulled} deskripsi dari Olah Nilai. Klik Simpan untuk menyimpan."
                : 'Semua baris yang tersedia di Olah Nilai sudah terisi.')
            ->color($pulled > 0 ? 'info' : 'gray')
            ->send();
    }

    public function simpan(): void
    {
        $rombel = $this->rombel();
        $subject = $this->subject();

        if (! $rombel || ! $subject) {
            return;
        }

        $this->validate([
            'deskripsi.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $studentIds = $this->students->pluck('id')->all();
        $semester = (int) ($this->data['semester'] ?? 1);
        $saved = 0;

        foreach ($this->deskripsi as $studentId => $rawNote) {
            $studentId = (int) $studentId;

            if (! in_array($studentId, $studentIds, true)) {
                continue;
            }

            $note = filled($rawNote) ? trim((string) $rawNote) : null;

            $card = ReportCard::firstOrNew([
                'student_id' => $studentId,
                'type' => 'semester',
                'semester' => $semester,
                'academic_year' => $rombel->academic_year,
            ]);

            // Santri tanpa rapot dan tanpa isian deskripsi tidak perlu dibuatkan rapot kosong.
            if (! $card->exists && $note === null) {
                continue;
            }

            if (! $card->exists) {
                $card->created_by = auth()->id();
                $card->rombel_id = $rombel->id;
                $card->kuttab = $rombel->level;
                $card->homeroom_teacher_id = $rombel->homeroom_teacher_id;
                $card->save();
            } elseif (! $card->rombel_id) {
                $card->rombel_id = $rombel->id;
                $card->save();
            }

            $grade = Grade::query()
                ->where('report_card_id', $card->id)
                ->where('subject_id', $subject->id)
                ->first();

            if ($grade) {
                if ($note === null && $grade->score === null) {
                    $grade->delete();
                } else {
                    $grade->update(['note' => $note]);
                }
                $saved++;
            } elseif ($note !== null) {
                Grade::create([
                    'report_card_id' => $card->id,
                    'subject_id' => $subject->id,
                    'score' => null,
                    'note' => $note,
                ]);
                $saved++;
            }
        }

        $this->loadDeskripsi();

        Notification::make()
            ->title("Deskripsi nilai {$subject->name} untuk {$saved} santri tersimpan.")
            ->success()
            ->send();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'ortu';
    }
}
