<?php

namespace App\Filament\Resources\ScoreSheetResource\RelationManagers;

use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

/**
 * Tabel nilai per santri pada satu lembar Olah Nilai Mapel.
 *
 * Tampilan tabel = sheet "Rekap" (seluruh nilai turunan), sedangkan form
 * modalnya = sheet "Sikap" + "Akademik" untuk satu santri.
 */
class RowsRelationManager extends RelationManager
{
    protected static string $relationship = 'rows';

    protected static ?string $title = 'Nilai Santri';

    protected static ?string $modelLabel = 'Nilai Santri';

    /**
     * Pilihan nilai tiap aspek sikap (20 / 25 / 30) beserta artinya.
     *
     * @return array<int, string>
     */
    protected static function aspectOptions(): array
    {
        return [
            30 => '30 — Terpenuhi',
            25 => '25 — Sebagian terpenuhi',
            20 => '20 — Belum terpenuhi',
        ];
    }

    /** Nilai awal tiap aspek sikap harian: terpenuhi. */
    public const DEFAULT_DAILY_ASPECT = 30;

    /**
     * Aspek sikap harian. Sudah bernilai 30 sejak pertemuan ditambahkan —
     * guru tinggal menurunkan bagi santri yang perlu, bukan mengisi satu per satu.
     */
    public static function dailyAspect(string $key, string $label): Forms\Components\Select
    {
        return Forms\Components\Select::make($key)
            ->label($label)
            ->options(self::aspectOptions())
            ->default(self::DEFAULT_DAILY_ASPECT)
            ->native(false)
            ->live();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->label('Santri')
                    // Hanya santri rombel lembar ini — penambahan massal
                    // dilakukan lewat tombol "Tarik Santri dari Rombel".
                    ->options(fn (?ScoreSheetStudent $record): array => $this->studentOptions($record))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->disabledOn('edit'),

                Forms\Components\Tabs::make('nilai')
                    ->columnSpanFull()
                    ->tabs([
                        // ------------------------------------------- SIKAP
                        Forms\Components\Tabs\Tab::make('Sikap')
                            ->icon('heroicon-o-hand-thumb-up')
                            ->schema([
                                Forms\Components\Repeater::make('attitude_meetings')
                                    ->label('Nilai Sikap Harian (per pertemuan)')
                                    ->addActionLabel('Tambah Pertemuan')
                                    ->maxItems(ScoreSheet::MAX_ATTITUDE_MEETINGS)
                                    ->defaultItems(0)
                                    ->columns(3)
                                    ->schema([
                                        self::dailyAspect('d', 'Kedisiplinan (D)'),
                                        self::dailyAspect('t', 'Ketertiban (T)'),
                                        self::dailyAspect('a', 'Keaktifan (A)'),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Placeholder::make('tanggal_pertemuan')
                                    ->label('Tanggal pertemuan')
                                    ->content(fn (): HtmlString => $this->meetingDateList())
                                    ->columnSpanFull(),

                                Forms\Components\Fieldset::make('Sikap saat Ujian MID')
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Select::make('attitude_mid.d')
                                            ->label('Kedisiplinan (D)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                        Forms\Components\Select::make('attitude_mid.t')
                                            ->label('Ketertiban (T)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                        Forms\Components\Select::make('attitude_mid.j')
                                            ->label('Kejujuran (J)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                    ]),

                                Forms\Components\Fieldset::make('Sikap saat Ujian Semester')
                                    ->columns(3)
                                    ->schema([
                                        Forms\Components\Select::make('attitude_semester.d')
                                            ->label('Kedisiplinan (D)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                        Forms\Components\Select::make('attitude_semester.t')
                                            ->label('Ketertiban (T)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                        Forms\Components\Select::make('attitude_semester.j')
                                            ->label('Kejujuran (J)')
                                            ->options(self::aspectOptions())->native(false)->live(),
                                    ]),

                                Forms\Components\Placeholder::make('panduan_sikap')
                                    ->label('Panduan penilaian')
                                    ->content(new HtmlString(
                                        '<span class="text-xs">'
                                        .'<b>Kedisiplinan</b>: mengerjakan tugas &amp; kelengkapan alat belajar. '
                                        .'<b>Ketertiban</b>: menjaga adab tanpa diingatkan. '
                                        .'<b>Keaktifan</b>: aktif bertanya &amp; menjawab. '
                                        .'<b>Kejujuran</b> (khusus ujian): mengerjakan secara mandiri. '
                                        .'Keduanya terpenuhi = 30, salah satu = 25, belum = 20.'
                                        .'</span>'
                                    ))
                                    ->columnSpanFull(),
                            ]),

                        // ---------------------------------------- AKADEMIK
                        Forms\Components\Tabs\Tab::make('Akademik')
                            ->icon('heroicon-o-pencil-square')
                            ->schema([
                                Forms\Components\Repeater::make('assignments')
                                    ->label('Nilai Tugas Harian (NTH)')
                                    ->addActionLabel('Tambah Tugas')
                                    ->maxItems(ScoreSheet::MAX_ASSIGNMENTS)
                                    ->defaultItems(0)
                                    ->grid(4)
                                    ->schema([
                                        Forms\Components\TextInput::make('score')
                                            ->label('Nilai')
                                            ->numeric()->minValue(0)->maxValue(100)
                                            ->live(onBlur: true),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Repeater::make('quizzes')
                                    ->label('Nilai Ulangan Harian (NUH)')
                                    ->addActionLabel('Tambah Ulangan')
                                    ->maxItems(ScoreSheet::MAX_QUIZZES)
                                    ->defaultItems(0)
                                    ->grid(4)
                                    ->schema([
                                        Forms\Components\TextInput::make('score')
                                            ->label('Nilai')
                                            ->numeric()->minValue(0)->maxValue(100)
                                            ->live(onBlur: true),
                                    ])
                                    ->columnSpanFull(),

                                Forms\Components\Grid::make(2)->schema([
                                    Forms\Components\TextInput::make('mid_score')
                                        ->label('Nilai MID Semester')
                                        ->numeric()->minValue(0)->maxValue(100)
                                        ->live(onBlur: true),
                                    Forms\Components\TextInput::make('semester_score')
                                        ->label('Nilai Ujian Semester')
                                        ->numeric()->minValue(0)->maxValue(100)
                                        ->live(onBlur: true),
                                ]),
                            ]),

                        // ------------------------------------------- RAPOT
                        Forms\Components\Tabs\Tab::make('Rapot')
                            ->icon('heroicon-o-clipboard-document-check')
                            ->schema([
                                Forms\Components\Placeholder::make('ringkasan')
                                    ->label('Ringkasan Perhitungan')
                                    ->content(fn (Forms\Get $get): HtmlString => $this->summaryFor($get))
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('academic_override')
                                    ->label('Nilai Akhir Akademik (Perbaikan)')
                                    ->helperText('Isi hanya bila nilai akademik perlu diperbaiki. Kosongkan untuk memakai hasil hitung.')
                                    ->numeric()->minValue(0)->maxValue(100)
                                    ->live(onBlur: true),

                                Forms\Components\Textarea::make('description')
                                    ->label('Deskripsi Capaian (untuk rapot)')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            // Judul modal memakai nama santri. recordTitleAttribute tidak bisa
            // menembus relasi ('student.name'), hasilnya kosong.
            ->recordTitle(fn (ScoreSheetStudent $record): string => $record->student?->name ?? 'Santri')
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Nama Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('attitude_average')
                    ->label('Rata Sikap')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('assignment_average')
                    ->label('NTH')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('quiz_average')
                    ->label('NUH')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('mid_score')
                    ->label('MID')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('semester_score')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('academic_final')
                    ->label('NAK')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->badge()
                    ->color(fn ($state): string => self::scoreColor($state)),
                Tables\Columns\TextColumn::make('report_score')
                    ->label('Nilai Rapot')
                    ->formatStateUsing(fn ($state): string => self::number($state))
                    ->badge()
                    ->color(fn ($state): string => self::scoreColor($state))
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('report_predikat')
                    ->label('Keterangan')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Istimewa', 'Sangat Baik' => 'success',
                        'Baik' => 'info',
                        'Cukup' => 'warning',
                        default => 'danger',
                    })
                    ->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('syncRombel')
                    ->label('Tarik Santri dari Rombel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('gray')
                    ->visible(fn (): bool => $this->getOwnerRecord()->rombel_id !== null)
                    ->action(function (): void {
                        /** @var ScoreSheet $sheet */
                        $sheet = $this->getOwnerRecord();
                        $added = $sheet->syncStudentsFromRombel();

                        Notification::make()
                            ->title($added > 0
                                ? "{$added} santri ditambahkan."
                                : 'Semua santri rombel sudah ada di lembar ini.')
                            ->color($added > 0 ? 'success' : 'warning')
                            ->send();
                    }),
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Santri'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Isi Nilai')
                    ->modalWidth('5xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(
                fn (Builder $query) => $query
                    ->select('score_sheet_students.*')
                    ->join('students', 'students.id', '=', 'score_sheet_students.student_id')
                    ->orderBy('students.name')
            );
    }

    /**
     * Ringkasan perhitungan dari isian form saat ini (belum perlu disimpan).
     */
    protected function summaryFor(Forms\Get $get): HtmlString
    {
        $row = new ScoreSheetStudent([
            'attitude_meetings' => $get('attitude_meetings') ?? [],
            'attitude_mid' => $get('attitude_mid') ?? [],
            'attitude_semester' => $get('attitude_semester') ?? [],
            'assignments' => $get('assignments') ?? [],
            'quizzes' => $get('quizzes') ?? [],
            'mid_score' => self::nullableNumber($get('mid_score')),
            'semester_score' => self::nullableNumber($get('semester_score')),
            'academic_override' => self::nullableNumber($get('academic_override')),
        ]);

        // Bobot diambil dari lembar induk agar perhitungan konsisten.
        $row->setRelation('scoreSheet', $this->getOwnerRecord());

        $rows = [
            'Rata-rata Sikap' => self::number($row->attitude_average),
            'Nilai Tugas Harian (NTH)' => self::number($row->assignment_average),
            'Nilai Ulangan Harian (NUH)' => self::number($row->quiz_average),
            'Nilai Akhir Akademik (NAK)' => self::number($row->academic_final).' — '.($row->academic_predikat ?? '—'),
            'Nilai Rapot' => '<b>'.self::number($row->report_score).'</b> — '.($row->report_predikat ?? '—'),
        ];

        $html = '<div class="text-sm space-y-1">';
        foreach ($rows as $label => $value) {
            $html .= "<div class=\"flex justify-between gap-4 border-b border-gray-100 dark:border-gray-700 py-1\"><span>{$label}</span><span>{$value}</span></div>";
        }
        $html .= '</div>';

        return new HtmlString($html);
    }

    /**
     * Pilihan santri untuk kolom "Santri".
     *
     * Saat menambah: santri rombel yang belum punya baris nilai.
     * Saat mengubah: santri baris itu sendiri wajib ikut, sebab tanpa opsi yang
     * cocok Filament hanya menampilkan angka ID, bukan namanya.
     *
     * @return array<int, string>
     */
    public function studentOptions(?ScoreSheetStudent $record = null): array
    {
        /** @var \App\Models\ScoreSheet $sheet */
        $sheet = $this->getOwnerRecord();

        $options = [];

        if ($rombel = $sheet->rombel) {
            $taken = $sheet->rows()
                ->when($record?->exists, fn ($q) => $q->whereKeyNot($record->getKey()))
                ->pluck('student_id');

            $options = $rombel->students()
                ->whereNotIn('students.id', $taken)
                ->pluck('students.name', 'students.id')
                ->all();
        }

        // Santri baris ini selalu ada, termasuk bila ia sudah keluar dari rombel.
        if ($record?->student) {
            $options[$record->student_id] = $record->student->name;
        }

        return $options;
    }

    /**
     * Daftar tanggal pertemuan dari lembar, sebagai acuan saat mengisi sikap.
     */
    protected function meetingDateList(): HtmlString
    {
        /** @var \App\Models\ScoreSheet $sheet */
        $sheet = $this->getOwnerRecord();
        $dates = [];

        foreach (($sheet->meeting_dates ?? []) as $i => $row) {
            $label = $sheet->dateLabel('meeting_dates', $i);
            if ($label) {
                $dates[] = 'Pertemuan '.($i + 1).': '.$label;
            }
        }

        return new HtmlString('<span class="text-xs">'.($dates
            ? e(implode(' · ', $dates))
            : 'Belum diisi — atur di bagian <b>Tanggal Penilaian</b> pada lembar nilai.')
            .'</span>');
    }

    protected static function nullableNumber(mixed $value): ?float
    {
        return ($value === null || $value === '') ? null : (float) $value;
    }

    protected static function number(int|float|string|null $value): string
    {
        return $value === null || $value === '' ? '—' : number_format((float) $value, 2);
    }

    protected static function scoreColor(int|float|string|null $value): string
    {
        if ($value === null || $value === '') {
            return 'gray';
        }

        return $value >= 88 ? 'success' : ($value >= 76 ? 'info' : ($value >= 65 ? 'warning' : 'danger'));
    }
}
