<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\StudentResource\Pages;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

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
                            ->required()
                            // Guru hampir selalu mengajar di satu kampus saja;
                            // isikan dari rombelnya agar tak perlu dicari.
                            ->default(fn () => self::defaultCampusId()),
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
                        Forms\Components\Select::make('rombels')
                            ->label('Rombel / Kelas')
                            // Di panel guru hanya rombel yang ia tangani, agar
                            // santri tidak sengaja ditaruh di kelas orang lain.
                            ->relationship('rombels', 'name', fn (Builder $query): Builder => self::isGuruPanel()
                                ? $query->whereIn('rombels.id', auth()->user()?->handledRombelIds() ?? [])
                                : $query)
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->required(fn (): bool => self::isGuruPanel() && self::hasHandledRombels())
                            ->helperText(fn (): string => self::isGuruPanel()
                                ? 'Santri langsung masuk ke rombel ini, sehingga ikut muncul di lembar nilai dan jurnal.'
                                : 'Boleh dikosongkan; keanggotaan rombel juga bisa diatur dari menu Rombel.')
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
                    ->description(fn (Student $record): ?string => $record->nis ? 'NIS: '.$record->nis : null)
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
                    ->formatStateUsing(fn (int $state): string => 'Kelas '.$state.' SD')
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
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    /**
     * Guru hanya boleh menghapus santri yang ia catat sendiri.
     *
     * Satu santri dipakai bersama lintas mapel dan rombel, jadi menghapusnya
     * berdampak jauh melampaui kelas si guru. Merapikan data milik bersama
     * tetap urusan admin.
     */
    public static function canDelete(Model $record): bool
    {
        if (self::isOrtuPanel()) {
            return false;
        }

        $user = auth()->user();

        if (self::isGuruPanel() && ! $user?->isSuperAdmin()) {
            return $record->created_by === $user?->id;
        }

        return true;
    }

    /** Hapus massal terlalu berisiko bagi guru — biarkan per baris saja. */
    public static function canDeleteAny(): bool
    {
        return ! self::isOrtuPanel()
            && (! self::isGuruPanel() || (auth()->user()?->isSuperAdmin() ?? false));
    }

    /**
     * Rombel yang ditangani guru yang sedang login.
     *
     * @return Collection<int, int>
     */
    protected static function handledRombelIds(): Collection
    {
        return auth()->user()?->handledRombelIds() ?? collect();
    }

    protected static function hasHandledRombels(): bool
    {
        return self::handledRombelIds()->isNotEmpty();
    }

    /**
     * Kampus yang diisikan lebih dulu pada form.
     *
     * Bagi guru: kampus rombel pertama yang ia tangani. Bagi peran lain, dan
     * bila kampusnya cuma satu, kampus itu — tidak ada yang perlu dipilih.
     */
    protected static function defaultCampusId(): ?int
    {
        if (self::isGuruPanel()) {
            $campusId = Rombel::whereIn('id', self::handledRombelIds())->value('campus_id');

            if ($campusId) {
                return $campusId;
            }
        }

        return Campus::count() === 1 ? Campus::value('id') : null;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        if (self::isGuruPanel()) {
            // Santri yang baru dicatat guru belum tentu sudah masuk rombel —
            // tanpa cabang created_by, ia langsung hilang dari pembuatnya.
            return $query->where(fn (Builder $q) => $q
                ->whereIn('id', $user->taughtStudentIds())
                ->orWhere('created_by', $user->id));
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
            StudentResource\RelationManagers\MonthlyTargetAchievementsRelationManager::class,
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
