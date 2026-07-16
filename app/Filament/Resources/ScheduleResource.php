<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\ScheduleResource\Pages;
use App\Models\Schedule;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Schedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Jadwal';

    protected static ?string $pluralModelLabel = 'Jadwal';

    protected static ?int $navigationSort = 3;

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'online' => 'Online',
            'offline' => 'Offline (Tatap Muka)',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detail Jadwal')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul / Topik')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('tutor_id')
                            ->label('Tutor')
                            ->relationship('tutor', 'name', fn (Builder $query) => $query->where('role', 'tutor'))
                            ->searchable()
                            ->preload()
                            ->required()
                            // Di panel guru, tutor terkunci ke akun yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Opsional untuk jadwal online'),
                        Forms\Components\Select::make('type')
                            ->label('Tipe')
                            ->options(self::typeOptions())
                            ->default('online')
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\TextInput::make('link')
                            ->label('Link Meeting')
                            ->url()
                            ->maxLength(255)
                            ->helperText('Contoh: link Zoom / Google Meet')
                            // Link hanya relevan untuk jadwal online
                            ->visible(fn (Forms\Get $get): bool => $get('type') === 'online'),
                    ]),
                Forms\Components\Section::make('Waktu & Peserta')
                    ->columns(2)
                    ->schema([
                        Forms\Components\DateTimePicker::make('start_time')
                            ->label('Waktu Mulai')
                            ->required()
                            ->native(false)
                            ->seconds(false),
                        Forms\Components\DateTimePicker::make('end_time')
                            ->label('Waktu Selesai')
                            ->native(false)
                            ->seconds(false)
                            ->after('start_time'),
                        Forms\Components\Select::make('students')
                            ->label('Siswa Peserta')
                            // Relasi Many-to-Many ke pivot schedule_student (tabel students)
                            ->relationship('students', 'name')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Waktu')
                    ->dateTime('D, d M Y • H:i')
                    ->sortable()
                    ->description(fn (Schedule $record): ?string => $record->end_time ? 'Selesai: ' . $record->end_time->format('H:i') : null)
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Topik')
                    ->searchable()
                    ->placeholder('—')
                    ->wrap(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('type')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::typeOptions()[$state] ?? $state)
                    ->icon(fn (string $state): string => $state === 'online' ? 'heroicon-m-video-camera' : 'heroicon-m-map-pin')
                    ->color(fn (string $state): string => $state === 'online' ? 'info' : 'warning'),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Siswa')
                    ->counts('students')
                    ->badge()
                    ->color('success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name'),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Tipe')
                    ->options(self::typeOptions()),
                Tables\Filters\SelectFilter::make('tutor_id')
                    ->label('Tutor')
                    ->relationship('tutor', 'name', fn (Builder $query) => $query->where('role', 'tutor')),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_time', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        if (self::isGuruPanel()) {
            return $query->where('tutor_id', $user->id);
        }

        if (self::isOrtuPanel()) {
            return $query->whereHas('students', fn (Builder $q) => $q->whereIn('students.id', $user->childrenIds()));
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchedules::route('/'),
            'create' => Pages\CreateSchedule::route('/create'),
            'edit' => Pages\EditSchedule::route('/{record}/edit'),
        ];
    }
}
