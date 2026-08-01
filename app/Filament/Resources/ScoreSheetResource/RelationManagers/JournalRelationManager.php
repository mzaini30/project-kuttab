<?php

namespace App\Filament\Resources\ScoreSheetResource\RelationManagers;

use App\Models\JournalAbsence;
use App\Models\JournalEntry;
use App\Models\ScoreSheet;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

/**
 * Jurnal Pembelajaran Guru Mapel — satu baris per pertemuan.
 *
 * Tampilan tabelnya sepadan jurnal cetak: pertemuan, hari/tanggal, materi,
 * jenis penilaian, dan santri yang tidak hadir.
 */
class JournalRelationManager extends RelationManager
{
    protected static string $relationship = 'journalEntries';

    protected static ?string $title = 'Jurnal Pembelajaran';

    protected static ?string $modelLabel = 'Pertemuan';

    protected static ?string $icon = 'heroicon-o-book-open';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pertemuan')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('meeting_no')
                            ->label('Pertemuan ke-')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->required()
                            ->default(fn (): int => $this->nextMeetingNo()),
                        Forms\Components\DatePicker::make('held_on')
                            ->label('Hari / Tanggal')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->live()
                            ->helperText(fn (?string $state): string => $state
                                ? Carbon::parse($state)->translatedFormat('l')
                                : 'Nama hari muncul setelah tanggal dipilih.'),
                        Forms\Components\Select::make('attitude_index')
                            ->label('Kolom sikap ke-')
                            ->options(array_combine(
                                range(1, ScoreSheet::MAX_ATTITUDE_MEETINGS),
                                range(1, ScoreSheet::MAX_ATTITUDE_MEETINGS)
                            ))
                            ->native(false)
                            ->placeholder('Tidak ditautkan')
                            ->helperText('Isi hanya bila pertemuan ini dinilai sikapnya.'),

                        Forms\Components\Textarea::make('topic')
                            ->label('Judul / Poin Penting Materi Pembahasan')
                            ->rows(3)
                            ->columnSpanFull(),

                        Forms\Components\CheckboxList::make('assessment_types')
                            ->label('Jenis Penilaian yang dilakukan')
                            ->options(JournalEntry::ASSESSMENT_TYPES)
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Presensi Santri')
                    ->description('Cukup daftarkan santri yang TIDAK hadir. Sisanya dianggap hadir.')
                    ->schema([
                        Forms\Components\Toggle::make('attendance_recorded_at')
                            ->label('Presensi sudah diisi')
                            ->helperText('Wajib dinyalakan agar pertemuan ini ikut dihitung pada rekap kehadiran. Selama mati, pertemuan dianggap belum dipresensi — bukan berarti semua hadir.')
                            ->formatStateUsing(fn ($state): bool => filled($state))
                            // Waktu pencatatan pertama dipertahankan agar tidak
                            // bergeser tiap kali jurnal disunting ulang.
                            ->dehydrateStateUsing(fn ($state, ?JournalEntry $record) => $state
                                ? ($record?->attendance_recorded_at ?? now())
                                : null),

                        Forms\Components\Repeater::make('absences')
                            ->relationship()
                            ->label('Santri yang tidak hadir')
                            ->addActionLabel('Tambah santri tidak hadir')
                            ->defaultItems(0)
                            ->columns(3)
                            ->schema([
                                Forms\Components\Select::make('student_id')
                                    ->label('Santri')
                                    ->options(fn (): array => $this->studentOptions())
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                Forms\Components\Select::make('status')
                                    ->label('Keterangan')
                                    ->options(JournalAbsence::STATUSES)
                                    ->default('alpha')
                                    ->native(false)
                                    ->required(),
                                Forms\Components\TextInput::make('notes')
                                    ->label('Catatan')
                                    ->maxLength(255),
                            ]),
                    ]),

                Forms\Components\Textarea::make('notes')
                    ->label('Keterangan lain')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('meeting_no')
            ->columns([
                Tables\Columns\TextColumn::make('meeting_no')
                    ->label('Pertemuan')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('held_on')
                    ->label('Hari / Tanggal')
                    ->date('d M Y')
                    ->description(fn (JournalEntry $record): string => $record->held_on?->translatedFormat('l') ?? '')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('topic')
                    ->label('Judul / Poin Penting Materi')
                    ->wrap()
                    ->limit(90)
                    ->placeholder('Belum diisi'),
                Tables\Columns\TextColumn::make('assessment_label')
                    ->label('Jenis Penilaian')
                    ->badge()
                    ->color('info')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('absence_label')
                    ->label('Tidak Hadir')
                    ->wrap()
                    ->color(fn (JournalEntry $record): string => $record->attendanceRecorded() ? 'gray' : 'warning')
                    // Nilainya dirakit dari record, bukan dari state, supaya
                    // dua keadaan yang mudah tertukar tetap terbaca berbeda:
                    // presensi belum disentuh vs presensi terisi & semua hadir.
                    ->state(function (JournalEntry $record): string {
                        if (! $record->attendanceRecorded()) {
                            return 'Belum dipresensi';
                        }

                        return $record->absence_label ?: 'Semua hadir';
                    }),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('absences.student'))
            ->headerActions([
                Tables\Actions\Action::make('siapkanPertemuan')
                    ->label('Siapkan '.ScoreSheet::JOURNAL_MEETINGS.' Pertemuan')
                    ->icon('heroicon-o-squares-plus')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Membuat baris pertemuan kosong yang belum ada, seperti jurnal cetak yang sudah bernomor. Pertemuan yang sudah terisi tidak diubah.')
                    ->action(fn () => $this->siapkanPertemuan()),
                Tables\Actions\Action::make('salinTanggal')
                    ->label('Salin Tanggal ke Lembar Nilai')
                    ->icon('heroicon-o-calendar-days')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Tanggal pertemuan pada jurnal disalin ke kolom "Tanggal Pertemuan (Sikap Harian)" di lembar nilai, agar tidak perlu diketik dua kali.')
                    ->action(fn () => $this->salinTanggal()),
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak Jurnal')
                    ->icon('heroicon-o-printer')
                    ->url(fn (): string => route('jurnal.cetak', $this->getOwnerRecord()))
                    ->openUrlInNewTab(),
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Pertemuan')
                    ->modalWidth('3xl')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['recorded_by'] = auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Isi Jurnal')
                    ->modalWidth('3xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('meeting_no')
            ->emptyStateHeading('Jurnal masih kosong')
            ->emptyStateDescription('Gunakan "Siapkan '.ScoreSheet::JOURNAL_MEETINGS.' Pertemuan" untuk membuat baris bernomor seperti jurnal cetak.');
    }

    /**
     * Nomor pertemuan berikutnya yang belum terpakai.
     */
    protected function nextMeetingNo(): int
    {
        return ((int) $this->getOwnerRecord()->journalEntries()->max('meeting_no')) + 1;
    }

    /**
     * Buat baris pertemuan kosong 1..N yang belum ada.
     */
    protected function siapkanPertemuan(): void
    {
        /** @var ScoreSheet $sheet */
        $sheet = $this->getOwnerRecord();

        $existing = $sheet->journalEntries()->pluck('meeting_no')->all();
        $created = 0;

        foreach (range(1, ScoreSheet::JOURNAL_MEETINGS) as $no) {
            if (in_array($no, $existing, true)) {
                continue;
            }

            $sheet->journalEntries()->create([
                'meeting_no' => $no,
                'recorded_by' => auth()->id(),
            ]);
            $created++;
        }

        Notification::make()
            ->title($created > 0
                ? "{$created} baris pertemuan disiapkan."
                : 'Seluruh pertemuan sudah ada.')
            ->color($created > 0 ? 'success' : 'warning')
            ->send();
    }

    /**
     * Salin tanggal jurnal ke kolom tanggal sikap pada lembar nilai.
     *
     * Sengaja dijalankan atas permintaan, bukan otomatis saat menyimpan —
     * `meeting_dates` juga bisa diisi manual, dan menimpanya diam-diam akan
     * membingungkan.
     */
    protected function salinTanggal(): void
    {
        /** @var ScoreSheet $sheet */
        $sheet = $this->getOwnerRecord();

        $dates = $sheet->meeting_dates ?? [];
        $changed = 0;

        foreach (JournalEntry::datesFor($sheet) as $meetingNo => $date) {
            // Kolom sikap hanya sebanyak MAX_ATTITUDE_MEETINGS; pertemuan
            // jurnal di luar itu memang tidak punya padanan.
            $index = $meetingNo - 1;

            if ($index < 0 || $index >= ScoreSheet::MAX_ATTITUDE_MEETINGS) {
                continue;
            }

            if (($dates[$index]['date'] ?? null) === $date) {
                continue;
            }

            $dates[$index] = ['date' => $date];
            $changed++;
        }

        if ($changed > 0) {
            // Lubang di tengah harus tetap jadi slot kosong. Merapatkannya
            // dengan array_values() akan menggeser tanggal ke kolom sikap yang
            // salah — mis. pertemuan 3 mendarat di kolom 2.
            ksort($dates);
            $padded = [];

            foreach (range(0, array_key_last($dates)) as $index) {
                $padded[$index] = $dates[$index] ?? ['date' => null];
            }

            $sheet->update(['meeting_dates' => $padded]);
        }

        Notification::make()
            ->title($changed > 0
                ? "{$changed} tanggal disalin ke lembar nilai."
                : 'Tidak ada tanggal baru untuk disalin.')
            ->color($changed > 0 ? 'success' : 'warning')
            ->send();
    }

    /**
     * Santri rombel lembar ini, untuk pilihan ketidakhadiran.
     *
     * @return array<int, string>
     */
    public function studentOptions(): array
    {
        /** @var ScoreSheet $sheet */
        $sheet = $this->getOwnerRecord();

        return $sheet->rombel
            ? $sheet->rombel->students()->pluck('students.name', 'students.id')->all()
            : [];
    }
}
