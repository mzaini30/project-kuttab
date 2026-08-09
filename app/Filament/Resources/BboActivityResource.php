<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\BboActivityResource\Pages;
use App\Filament\Resources\BboActivityResource\RelationManagers;
use App\Models\BboActivity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * BBO (Belajar Bersama Orang Tua) — penugasan yang dikerjakan santri di rumah
 * bersama orang tuanya, beserta laporan pelaksanaannya per santri.
 */
class BboActivityResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = BboActivity::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Kegiatan BBO';

    protected static ?string $pluralModelLabel = 'BBO';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Penugasan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('rombel_id')
                            ->label('Rombel / Kelas')
                            ->relationship('rombel', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Tidak terkait mapel tertentu'),
                        Forms\Components\TextInput::make('title')
                            ->label('Judul Kegiatan')
                            ->default('Belajar Bersama Orangtua')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('subject_line')
                            ->label('Baris Mapel pada Kop')
                            ->placeholder("Kisah, Syu'abul Iman, dan Matematika")
                            ->helperText('Dicetak di bawah nama kelas, dalam kurung.')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('assigned_on')
                            ->label('Periode Mulai')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('period_end')
                            ->label('Periode Selesai')
                            ->afterOrEqual('assigned_on'),
                        Forms\Components\DatePicker::make('due_on')
                            ->label('Lembar Dikembalikan')
                            ->helperText('Tanggal lembar BBO harus dikembalikan orang tua.'),
                        Forms\Components\Select::make('tutor_id')
                            ->label('Guru Pemberi Tugas')
                            ->relationship('tutor', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload()
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\FileUpload::make('attachment_path')
                            ->label('Lampiran')
                            ->directory('bbo')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->downloadable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['rombel', 'subject', 'tutor']))
            ->columns([
                Tables\Columns\TextColumn::make('assigned_on')
                    ->label('Diberikan')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Kegiatan')
                    ->searchable()
                    ->weight('medium')
                    ->wrap()
                    ->description(fn (BboActivity $record): ?string => $record->subject?->name),
                Tables\Columns\TextColumn::make('rombel.name')
                    ->label('Rombel')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('lapor')
                    ->label('Laporan Masuk')
                    ->state(function (BboActivity $record): string {
                        $total = $record->reports()->count();

                        return $total === 0 ? 'Belum disiapkan' : $record->submittedCount()." / {$total}";
                    })
                    ->badge()
                    ->color(fn (BboActivity $record): string => $record->reports()->count() === 0 ? 'gray' : 'info'),
                Tables\Columns\TextColumn::make('due_on')
                    ->label('Batas Lapor')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label('Guru')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('rombel_id')
                    ->label('Rombel')
                    ->relationship('rombel', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name'),
            ])
            ->actions([
                Tables\Actions\Action::make('prepare')
                    ->label('Siapkan Laporan')
                    ->icon('heroicon-o-user-plus')
                    ->color('gray')
                    ->visible(fn (): bool => ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->modalDescription('Menambahkan baris laporan untuk santri rombel yang belum punya baris. Laporan yang sudah terisi tidak diubah.')
                    ->action(function (BboActivity $record): void {
                        $added = $record->prepareReports();

                        Notification::make()
                            ->title($added > 0
                                ? "{$added} santri disiapkan."
                                : 'Seluruh santri rombel sudah punya baris laporan.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak Sekelas')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->visible(fn (BboActivity $record): bool => $record->reports()->exists())
                    ->url(fn (BboActivity $record): string => route('bbo.rombel', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('assigned_on', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Panel guru: hanya penugasan yang dibuat sendiri.
        if ($user && ! $user->isSuperAdmin() && self::isGuruPanel()) {
            return $query->where('tutor_id', $user->id);
        }

        // Panel ortu: hanya kegiatan pada rombel anaknya.
        if ($user && ! $user->isSuperAdmin() && self::isOrtuPanel()) {
            return $query->whereHas('reports', fn (Builder $q) => $q->whereIn('student_id', $user->childrenIds()));
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TasksRelationManager::class,
            RelationManagers\ReportsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBboActivities::route('/'),
            'create' => Pages\CreateBboActivity::route('/create'),
            'edit' => Pages\EditBboActivity::route('/{record}/edit'),
        ];
    }
}
