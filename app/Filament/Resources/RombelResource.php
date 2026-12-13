<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\RombelResource\Pages;
use App\Filament\Resources\RombelResource\RelationManagers\StudentsRelationManager;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Services\RombelRanker;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RombelResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = Rombel::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'Rombel / Rombongan Belajar';

    protected static ?string $pluralModelLabel = 'Rombel / Rombongan Belajar';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Rombel')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Ajaran')
                            ->placeholder('2026/2027')
                            ->required()
                            ->maxLength(20),
                        Forms\Components\Select::make('level')
                            ->label('Level Kuttab')
                            ->options(array_combine(Rombel::LEVELS, Rombel::LEVELS))
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('paralel')
                            ->label('Paralel')
                            ->options(array_combine(Rombel::PARALELS, Rombel::PARALELS))
                            ->native(false),
                        Forms\Components\TextInput::make('code')
                            ->label('Kode')
                            ->placeholder('1A')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Rombel')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Nama rombel otomatis mengikuti Level Kuttab + Paralel.'),
                    ]),
                Forms\Components\Section::make('Pengajar')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('homeroom_teacher_id')
                            ->label('Wali Kelas')
                            ->relationship('homeroomTeacher', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('assistant_teacher_id')
                            ->label('Pendamping')
                            ->relationship('assistantTeacher', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Rombel')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('level')
                    ->label('Level')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Jml Santri')
                    ->counts('students')
                    ->badge()
                    ->color('success'),
                Tables\Columns\TextColumn::make('homeroomTeacher.name')
                    ->label('Wali Kelas')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('campus_id')
                    ->label('Kampus')
                    ->relationship('campus', 'name'),
                Tables\Filters\SelectFilter::make('level')
                    ->label('Level')
                    ->options(array_combine(Rombel::LEVELS, Rombel::LEVELS)),
                Tables\Filters\SelectFilter::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => Rombel::query()
                        ->distinct()
                        ->orderByDesc('academic_year')
                        ->pluck('academic_year', 'academic_year')
                        ->all()),
            ])
            ->headerActions([
                Tables\Actions\Action::make('repairNames')
                    ->label('Perbaiki Nama Rombel')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Perbaiki Nama Semua Rombel')
                    ->modalDescription('Nama akan diseragamkan menjadi Level + Paralel, misalnya "Awwal Alif". Kode rombel tidak diubah.')
                    ->action(function (): void {
                        $count = 0;
                        Rombel::query()->each(function (Rombel $rombel) use (&$count): void {
                            $name = trim(($rombel->level ?? '').' '.($rombel->paralel ?? ''));
                            if ($name !== '' && $rombel->name !== $name) {
                                $rombel->name = $name;
                                $rombel->saveQuietly();
                                $count++;
                            }
                        });

                        Notification::make()
                            ->title("{$count} nama rombel diperbaiki.")
                            ->success()
                            ->send();
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('rank')
                    ->label('Hitung Peringkat')
                    ->icon('heroicon-o-trophy')
                    ->color('warning')
                    ->modalHeading('Hitung Peringkat Rombel')
                    ->modalDescription('Peringkat dihitung dari rata-rata nilai rapot santri pada periode yang dipilih.')
                    ->form([
                        Forms\Components\Select::make('semester')
                            ->label('Semester')
                            ->options([1 => 'Ganjil', 2 => 'Genap'])
                            ->default(1)
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('type')
                            ->label('Jenis Rapot')
                            ->options(ReportCard::TYPES)
                            ->default('semester')
                            ->required()
                            ->native(false),
                    ])
                    ->action(function (Rombel $record, array $data): void {
                        $count = app(RombelRanker::class)
                            ->rankRombel($record, (int) $data['semester'], $data['type']);

                        Notification::make()
                            ->title($count > 0
                                ? "Peringkat dihitung untuk {$count} rapot."
                                : 'Tidak ada rapot bernilai pada periode itu.')
                            ->color($count > 0 ? 'success' : 'warning')
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            StudentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRombels::route('/'),
            'create' => Pages\CreateRombel::route('/create'),
            'edit' => Pages\EditRombel::route('/{record}/edit'),
        ];
    }
}
