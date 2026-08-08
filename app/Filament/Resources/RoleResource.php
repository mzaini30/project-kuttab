<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\RoleResource\Pages;
use App\Models\Role;
use App\Services\AccessControl;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Hak Akses — peran pengguna dan menu panel admin yang boleh dibukanya.
 */
class RoleResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = Role::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Manajemen Pengguna';

    protected static ?string $modelLabel = 'Peran';

    protected static ?string $pluralModelLabel = 'Hak Akses';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Peran')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Peran')
                            ->placeholder('mis. Bendahara')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            // Key ikut terisi dari nama saat membuat peran baru.
                            ->afterStateUpdated(function (Forms\Set $set, Forms\Get $get, ?string $state): void {
                                if (blank($get('key'))) {
                                    $set('key', Str::snake(Str::lower((string) $state)));
                                }
                            }),
                        Forms\Components\TextInput::make('key')
                            ->label('Kode Peran')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->helperText('Dipakai sistem sebagai penanda peran; tidak bisa diubah untuk peran bawaan.')
                            ->disabled(fn (?Role $record): bool => (bool) $record?->is_system)
                            ->dehydrated(),
                        Forms\Components\Select::make('panel')
                            ->label('Panel yang Boleh Dimasuki')
                            ->options(Role::panelOptions())
                            ->placeholder('Tidak punya akses panel')
                            ->native(false)
                            ->helperText('Peran staf baru umumnya memakai Panel Admin.'),
                        Forms\Components\TextInput::make('description')
                            ->label('Keterangan')
                            ->maxLength(255),
                    ]),
                Forms\Components\Section::make('Menu Panel Admin')
                    ->description('Centang menu yang boleh dibuka peran ini. Menu yang tidak dicentang benar-benar tertutup, bukan sekadar disembunyikan.')
                    ->schema(fn (): array => static::permissionFields())
                    ->visible(fn (?Role $record): bool => ! $record?->isSuperAdmin()),
                Forms\Components\Placeholder::make('super_admin_note')
                    ->label('')
                    ->content('Super Admin selalu memiliki akses penuh ke seluruh menu. Ini disengaja agar pengelola tidak bisa mengunci dirinya sendiri dari sistem.')
                    ->visible(fn (?Role $record): bool => (bool) $record?->isSuperAdmin()),
            ]);
    }

    /**
     * Satu CheckboxList per grup navigasi, dibangun dari menu yang benar-benar
     * terdaftar sehingga menu baru muncul sendiri di sini.
     *
     * @return array<int, Forms\Components\Component>
     */
    protected static function permissionFields(): array
    {
        $fields = [];

        foreach (app(AccessControl::class)->catalog() as $group => $items) {
            $fields[] = Forms\Components\CheckboxList::make('permissions.'.Str::slug($group))
                ->label($group)
                ->options($items)
                ->columns(2)
                ->bulkToggleable()
                ->gridDirection('row');
        }

        return $fields;
    }

    /**
     * Susun izin datar menjadi bentuk bergrup yang dipakai formulir.
     *
     * @param  array<int, string>  $flat
     * @return array<string, array<int, string>>
     */
    public static function groupPermissions(array $flat): array
    {
        $grouped = [];

        foreach (app(AccessControl::class)->catalog() as $group => $items) {
            $grouped[Str::slug($group)] = array_values(array_intersect(array_keys($items), $flat));
        }

        return $grouped;
    }

    /**
     * Ratakan kembali izin bergrup dari formulir menjadi daftar slug.
     *
     * @param  array<string, mixed>  $grouped
     * @return array<int, string>
     */
    public static function flattenPermissions(array $grouped): array
    {
        $flat = [];

        foreach ($grouped as $items) {
            if (is_array($items)) {
                $flat = array_merge($flat, $items);
            }
        }

        return array_values(array_unique($flat));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Peran')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Role $record): ?string => $record->description),
                Tables\Columns\TextColumn::make('key')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->searchable(),
                Tables\Columns\TextColumn::make('panel')
                    ->label('Panel')
                    ->formatStateUsing(fn (?string $state): string => Role::panelOptions()[$state] ?? 'Tanpa panel')
                    ->badge()
                    ->color(fn (?string $state): string => $state ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('menu')
                    ->label('Menu Terbuka')
                    ->state(fn (Role $record): string => $record->isSuperAdmin()
                        ? 'Seluruh menu'
                        : $record->permissions()->count().' menu')
                    ->badge()
                    ->color(fn (Role $record): string => $record->isSuperAdmin() ? 'danger' : 'success'),
                Tables\Columns\TextColumn::make('users_count')
                    ->label('Pengguna')
                    ->counts('users')
                    ->badge()
                    ->color('gray')
                    ->alignCenter(),
                Tables\Columns\IconColumn::make('is_system')
                    ->label('Bawaan')
                    ->boolean()
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-pencil')
                    ->trueColor('gray')
                    ->falseColor('success')
                    ->tooltip(fn (Role $record): string => $record->is_system
                        ? 'Peran bawaan sistem, tidak bisa dihapus'
                        : 'Peran tambahan'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    // Peran bawaan dipakai pengecekan di dalam kode; menghapusnya
                    // akan membuat pengguna lama kehilangan akses.
                    ->visible(fn (Role $record): bool => ! $record->is_system),
            ])
            ->defaultSort('name');
    }

    public static function canDelete(Model $record): bool
    {
        return ! $record->is_system;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
