<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\StudentResource\Pages;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Student::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Data Master';

    protected static ?string $modelLabel = 'Siswa / Santri';

    protected static ?string $pluralModelLabel = 'Siswa / Santri';

    protected static ?int $navigationSort = 2;

    /** @return array<int, string> */
    public static function gradeOptions(): array
    {
        return [1 => 'Kelas 1', 2 => 'Kelas 2', 3 => 'Kelas 3', 4 => 'Kelas 4', 5 => 'Kelas 5', 6 => 'Kelas 6'];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'active' => 'Aktif',
            'inactive' => 'Nonaktif',
            'graduated' => 'Lulus',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Siswa')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nickname')
                            ->label('Nama Panggilan')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nis')
                            ->label('NIS')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('nik')
                            ->label('NIK')
                            ->maxLength(32),
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])
                            ->default('L')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('grade_level')
                            ->label('Kelas (SD)')
                            ->options(self::gradeOptions())
                            ->default(1)
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('birth_date')
                            ->label('Tanggal Lahir'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::statusOptions())
                            ->default('active')
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('address')
                            ->label('Alamat')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Data Pendaftaran')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('previous_school')
                            ->label('Asal Sekolah')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('registration_class')
                            ->label('Mendaftar untuk Kelas')
                            ->placeholder('mis. Kuttab Awwal')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('registered_at')
                            ->label('Tanggal Pendaftaran'),
                    ]),
                Forms\Components\Section::make('Akun Orang Tua (login)')
                    ->description('Tautkan akun login orang tua. Data lengkap Ayah/Ibu dikelola di tab "Orang Tua / Wali".')
                    ->schema([
                        Forms\Components\Select::make('parents')
                            ->label('Akun Orang Tua')
                            // Relasi Many-to-Many; hanya user berperan parent
                            ->relationship('parents', 'name', fn (Builder $query) => $query->where('role', 'parent'))
                            ->multiple()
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
                    ->label('Nama')
                    ->description(fn (Student $record): ?string => $record->nis ? 'NIS: ' . $record->nis : null)
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('grade_level')
                    ->label('Kelas')
                    ->formatStateUsing(fn (int $state): string => 'Kelas ' . $state . ' SD')
                    ->sortable(),
                Tables\Columns\TextColumn::make('gender')
                    ->label('L/P')
                    ->formatStateUsing(fn (string $state): string => $state === 'L' ? 'Laki-laki' : 'Perempuan')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'L' ? 'info' : 'warning'),
                Tables\Columns\TextColumn::make('parents.name')
                    ->label('Orang Tua')
                    ->badge()
                    ->separator(',')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        'graduated' => 'info',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('campus_id')
                    ->label('Kampus')
                    ->relationship('campus', 'name'),
                Tables\Filters\SelectFilter::make('grade_level')
                    ->label('Kelas')
                    ->options(self::gradeOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::statusOptions()),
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

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        if (self::isGuruPanel()) {
            return $query->whereIn('id', $user->taughtStudentIds());
        }

        if (self::isOrtuPanel()) {
            return $query->whereIn('id', $user->childrenIds());
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            StudentResource\RelationManagers\GuardiansRelationManager::class,
            StudentResource\RelationManagers\BillsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }
}
