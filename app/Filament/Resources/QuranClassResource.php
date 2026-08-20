<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\QuranClassResource\Pages;
use App\Filament\Resources\QuranClassResource\RelationManagers;
use App\Models\QuranClass;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rombel Kelas Qur'an — halaqah tahsin/tahfidz.
 */
class QuranClassResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = QuranClass::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Kelas Qur\'an';

    protected static ?string $pluralModelLabel = 'Rombel Kelas Qur\'an';

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Halaqah')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Halaqah')
                            ->placeholder('mis. Halaqah Abu Bakar')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('stage')
                            ->visible(fn () => false) // Sementara disembunyikan karena belum ada implementasi di sisi santri.
                            ->label('Penekanan')
                            ->options(QuranClass::stageOptions())
                            ->placeholder('Tahsin & Tahfidz')
                            ->native(false)
                            ->helperText('Opsional. Capaian tiap santri tetap dicatat pada kedua jalur.'),
                        Forms\Components\TextInput::make('level')
                            ->visible(fn () =>  false) // Sementara disembunyikan karena belum ada implementasi di sisi santri.
                            ->label('Tingkat')
                            ->placeholder('mis. Jilid 2 atau Juz 30')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Ajaran')
                            ->placeholder('2026/2027')
                            ->default(fn (): string => now()->month >= 7
                                ? now()->year . '/' . (now()->year + 1)
                                : (now()->year - 1) . '/' . now()->year)
                            ->required()
                            ->maxLength(20),
                        Forms\Components\Select::make('teacher_id')
                            ->label('Guru Qur\'an')
                            ->relationship(
                                'teacher',
                                'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin'])
                            )
                            ->searchable()
                            ->preload(),
                        Forms\Components\TextInput::make('schedule_note')
                            ->visible(fn () => false) // Sementara disembunyikan karena belum ada implementasi di sisi santri.
                            ->label('Jadwal')
                            ->placeholder('mis. Ahad–Kamis, 07.30–09.00')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['campus', 'teacher']))
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Halaqah')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (QuranClass $record): ?string => $record->schedule_note),
                Tables\Columns\TextColumn::make('stage')
                    ->label('Penekanan')
                    ->badge()
                    ->placeholder('Tahsin & Tahfidz')
                    ->formatStateUsing(fn (?string $state): string => QuranClass::stageOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === 'tahfidz' ? 'success' : 'info'),
                Tables\Columns\TextColumn::make('level')
                    ->label('Tingkat')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Guru Qur\'an')
                    ->placeholder('Belum ditunjuk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Santri')
                    ->counts('students')
                    ->badge()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage')
                    ->label('Jenjang')
                    ->options(QuranClass::stageOptions()),
                Tables\Filters\SelectFilter::make('campus_id')
                    ->label('Kampus')
                    ->relationship('campus', 'name'),
                Tables\Filters\SelectFilter::make('teacher_id')
                    ->label('Guru Qur\'an')
                    ->relationship('teacher', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Panel guru: hanya halaqah yang diampu sendiri.
        if ($user && !$user->isSuperAdmin() && self::isGuruPanel()) {
            return $query->where('teacher_id', $user->id);
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\StudentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuranClasses::route('/'),
            'create' => Pages\CreateQuranClass::route('/create'),
            'edit' => Pages\EditQuranClass::route('/{record}/edit'),
        ];
    }
}
