<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\ScoreSheetResource\Pages;
use App\Filament\Resources\ScoreSheetResource\RelationManagers\JournalRelationManager;
use App\Filament\Resources\ScoreSheetResource\RelationManagers\RowsRelationManager;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Services\ScoreSheetPublisher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScoreSheetResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = ScoreSheet::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Olah Nilai Mapel';

    protected static ?string $pluralModelLabel = 'Olah Nilai Mapel';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Lembar')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('tutor_id')
                            ->label('Pengampu')
                            ->relationship('tutor', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload()
                            // Di panel guru, pengampu terkunci ke akun yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\Select::make('rombel_id')
                            ->label('Rombel / Kelas')
                            ->relationship('rombel', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            // Tahun ajaran hanya diisi dari rombel bila masih kosong,
                            // agar nilai default / isian guru tidak tertimpa.
                            ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set): void {
                                $rombel = $state ? Rombel::find($state) : null;
                                if ($rombel && blank($get('academic_year'))) {
                                    $set('academic_year', $rombel->academic_year);
                                }
                            })
                            ->helperText('Seluruh santri rombel ini otomatis dimasukkan ke lembar nilai.'),
                        Forms\Components\Select::make('semester')
                            ->label('Semester')
                            ->options([1 => 'Ganjil', 2 => 'Genap'])
                            ->default(1)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Ajaran')
                            ->placeholder(ScoreSheet::currentAcademicYear())
                            ->default(ScoreSheet::currentAcademicYear())
                            ->required()
                            ->maxLength(20),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Tanggal Penilaian')
                    ->description('Tanggal tiap kolom penilaian, dipilih sendiri oleh guru. Berlaku untuk seluruh santri dan ikut tercetak pada rekap.')
                    ->collapsed()
                    ->columns(3)
                    ->schema([
                        self::dateRepeater('meeting_dates', 'Tanggal Pertemuan (Sikap Harian)', 'Tambah Pertemuan', ScoreSheet::MAX_ATTITUDE_MEETINGS),
                        self::dateRepeater('assignment_dates', 'Tanggal Tugas Harian', 'Tambah Tugas', ScoreSheet::MAX_ASSIGNMENTS),
                        self::dateRepeater('quiz_dates', 'Tanggal Ulangan Harian', 'Tambah Ulangan', ScoreSheet::MAX_QUIZZES),
                    ]),
                Forms\Components\Section::make('Bobot Penilaian')
                    ->description('Ubah hanya bila format penilaian berbeda dari standar.')
                    ->collapsed()
                    ->columns(4)
                    ->schema([
                        Forms\Components\TextInput::make('weight_assignment')
                            ->label('Tugas Harian (NTH)')
                            ->numeric()->suffix('%')->default(30)->required(),
                        Forms\Components\TextInput::make('weight_quiz')
                            ->label('Ulangan Harian (NUH)')
                            ->numeric()->suffix('%')->default(20)->required(),
                        Forms\Components\TextInput::make('weight_mid')
                            ->label('MID Semester')
                            ->numeric()->suffix('%')->default(20)->required(),
                        Forms\Components\TextInput::make('weight_semester')
                            ->label('Ujian Semester')
                            ->numeric()->suffix('%')->default(30)->required(),
                        Forms\Components\TextInput::make('weight_attitude')
                            ->label('Porsi Nilai Sikap')
                            ->numeric()->suffix('%')->default(55)->required()
                            ->helperText('Porsi sikap pada nilai rapot.'),
                        Forms\Components\TextInput::make('weight_academic')
                            ->label('Porsi Nilai Akademik')
                            ->numeric()->suffix('%')->default(45)->required()
                            ->helperText('Porsi akademik pada nilai rapot.'),
                    ]),
            ]);
    }

    /**
     * Repeater tanggal untuk satu kelompok kolom penilaian.
     */
    protected static function dateRepeater(string $name, string $label, string $addLabel, int $max): Forms\Components\Repeater
    {
        return Forms\Components\Repeater::make($name)
            ->label($label)
            ->addActionLabel($addLabel)
            ->maxItems($max)
            ->defaultItems(0)
            ->schema([
                Forms\Components\DatePicker::make('date')
                    ->label('Tanggal')
                    ->native(false)
                    ->displayFormat('d M Y'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('rombel.name')
                    ->label('Rombel')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label('Pengampu')
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => $state == 1 ? 'Ganjil' : 'Genap')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rows_count')
                    ->label('Jml Santri')
                    ->counts('rows')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name'),
                Tables\Filters\SelectFilter::make('rombel_id')
                    ->label('Rombel')
                    ->relationship('rombel', 'name'),
                Tables\Filters\SelectFilter::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap']),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Isi Nilai'),
                Tables\Actions\ActionGroup::make([
                    // Empat cetakan sepadan sheet pada berkas Excel.
                    Tables\Actions\Action::make('cetakSikap')
                        ->label('Cetak Daftar Nilai Sikap')
                        ->icon('heroicon-o-printer')
                        ->url(fn (ScoreSheet $record): string => route('olah-nilai.sikap', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('cetakAkademik')
                        ->label('Cetak Daftar Nilai Akademik')
                        ->icon('heroicon-o-printer')
                        ->url(fn (ScoreSheet $record): string => route('olah-nilai.akademik', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('rekap')
                        ->label('Cetak Rekap Nilai')
                        ->icon('heroicon-o-printer')
                        ->url(fn (ScoreSheet $record): string => route('olah-nilai.rekap', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('raport')
                        ->label('Cetak Nilai Rapot')
                        ->icon('heroicon-o-document-text')
                        ->url(fn (ScoreSheet $record): string => route('olah-nilai.raport', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('cetakJurnal')
                        ->label('Cetak Jurnal Pembelajaran')
                        ->icon('heroicon-o-book-open')
                        ->url(fn (ScoreSheet $record): string => route('jurnal.cetak', $record))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('publishMid')
                        ->label('Salin Nilai MID ke Rapot MID')
                        ->icon('heroicon-o-arrow-right-on-rectangle')
                        ->color('warning')
                        ->visible(fn (): bool => ! self::isOrtuPanel())
                        ->requiresConfirmation()
                        ->modalHeading('Salin nilai MID ke Rapot MID Semester')
                        ->modalDescription('Nilai MID Semester tiap santri (tanpa rumus) akan ditulis ke rapot MID pada mata pelajaran ini. Nilai yang sudah ada akan ditimpa.')
                        ->action(function (ScoreSheet $record): void {
                            $count = app(ScoreSheetPublisher::class)->publish($record, 'mid');

                            Notification::make()
                                ->title($count > 0
                                    ? "Nilai MID {$count} santri disalin ke Rapot MID."
                                    : 'Belum ada nilai MID yang bisa disalin.')
                                ->color($count > 0 ? 'success' : 'warning')
                                ->send();
                        }),
                    Tables\Actions\Action::make('publish')
                        ->label('Salin ke Rapot Semester')
                        ->icon('heroicon-o-arrow-right-on-rectangle')
                        ->color('warning')
                        ->visible(fn (): bool => ! self::isOrtuPanel())
                        ->requiresConfirmation()
                        ->modalHeading('Salin nilai ke Rapot Semester')
                        ->modalDescription('Nilai rapot & deskripsi tiap santri akan ditulis ke rapot semester pada mata pelajaran ini. Nilai yang sudah ada akan ditimpa.')
                        ->action(function (ScoreSheet $record): void {
                            $count = app(ScoreSheetPublisher::class)->publish($record);

                            Notification::make()
                                ->title($count > 0
                                    ? "Nilai {$count} santri disalin ke Rapot Akademik."
                                    : 'Belum ada nilai rapot yang bisa disalin.')
                                ->color($count > 0 ? 'success' : 'warning')
                                ->send();
                        }),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        // Guru hanya melihat lembar nilai mata pelajaran yang ia ampu.
        if (self::isGuruPanel()) {
            return $query->where('tutor_id', $user->id);
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RowsRelationManager::class,
            JournalRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListScoreSheets::route('/'),
            'create' => Pages\CreateScoreSheet::route('/create'),
            'edit' => Pages\EditScoreSheet::route('/{record}/edit'),
        ];
    }
}
