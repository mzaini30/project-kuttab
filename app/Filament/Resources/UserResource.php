<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\UserResource\Pages;
use App\Models\Role;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Manajemen Pengguna';

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?int $navigationSort = 1;

    /**
     * Seluruh peran yang dikenal sistem — dipakai untuk menampilkan label pada
     * tabel dan filter, jadi tetap memuat Super Admin agar barisnya terbaca
     * sebagaimana adanya.
     *
     * Diambil dari tabel `roles` supaya peran tambahan yang dibuat lewat menu
     * Hak Akses langsung ikut terbaca di sini.
     *
     * @return array<string, string>
     */
    public static function roleOptions(): array
    {
        return Role::options();
    }

    /**
     * Peran yang boleh diberikan oleh pengguna yang sedang login.
     *
     * Hanya super admin yang boleh mengangkat super admin baru. Tanpa batas
     * ini, peran mana pun yang dititipi menu Pengguna bisa mengangkat dirinya
     * sendiri menjadi super admin dan seluruh Hak Akses jadi tidak ada artinya.
     *
     * @return array<string, string>
     */
    public static function assignableRoleOptions(): array
    {
        $options = static::roleOptions();

        if (auth()->user()?->isSuperAdmin()) {
            return $options;
        }

        return array_diff_key($options, ['super_admin' => null]);
    }

    /**
     * Bolehkah pengguna yang sedang login mengutak-atik baris ini?
     *
     * Akun super admin hanya boleh disentuh sesama super admin — formulir
     * suntingnya memuat kolom password, jadi tanpa penjagaan ini peran biasa
     * bisa mengganti password super admin lalu masuk sebagai dia.
     */
    public static function canManage(User $record): bool
    {
        return ! $record->isSuperAdmin() || (bool) auth()->user()?->isSuperAdmin();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Akun')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Forms\Components\Select::make('role')
                            ->label('Peran')
                            ->options(self::assignableRoleOptions())
                            ->required()
                            ->native(false)
                            // Pilihan disaring di atas; ini menjaga bila nilainya
                            // disodorkan langsung ke request tanpa lewat formulir.
                            ->in(fn (): array => array_keys(self::assignableRoleOptions())),
                        Forms\Components\TextInput::make('phone')
                            ->label('No. Telepon')
                            ->tel()
                            ->maxLength(20),
                        Forms\Components\TextInput::make('nip')
                            ->label('NITP')
                            ->placeholder('mis. 201907 1 024')
                            ->maxLength(50),
                        Forms\Components\TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            // Wajib saat membuat baru, opsional saat edit
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->dehydrateStateUsing(fn (string $state): string => Hash::make($state))
                            ->helperText('Kosongkan jika tidak ingin mengubah password (saat edit).')
                            ->maxLength(255),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->icon('heroicon-m-envelope')
                    ->copyable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Peran')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::roleOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'tutor' => 'info',
                        'parent' => 'warning',
                        'student' => 'success',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('nip')
                    ->label('NITP')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('No. Telepon')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Peran')
                    ->options(self::roleOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->modalHeading(fn (User $record): string => "Reset Password — {$record->name}")
                    ->modalSubmitActionLabel('Simpan Password Baru')
                    ->form([
                        Forms\Components\TextInput::make('password')
                            ->label('Password Baru')
                            ->password()
                            ->revealable()
                            ->required()
                            ->minLength(8)
                            ->maxLength(255)
                            ->default(fn (): string => Str::password(12, symbols: false))
                            ->helperText('Sudah diisikan password acak. Ganti bila ingin menentukan sendiri, lalu sampaikan ke pengguna.'),
                    ])
                    ->visible(fn (User $record): bool => self::canManage($record))
                    ->action(function (User $record, array $data): void {
                        $record->update(['password' => Hash::make($data['password'])]);

                        // Perangkat yang masih memegang sesi lama ikut gugur,
                        // supaya password lama benar-benar tidak berlaku lagi.
                        $record->invalidateSessions();

                        // Dicatat sendiri: LogsActivity sengaja membuang kolom
                        // password, sehingga simpanan ini tidak menyisakan
                        // perubahan apa pun untuk dicatat otomatis — padahal
                        // justru inilah tindakan yang paling perlu berjejak.
                        $record->recordActivity('password_reset');

                        Notification::make()
                            ->title('Password berhasil direset.')
                            ->body("Sampaikan password baru ke {$record->name}.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make()
                    ->visible(fn (User $record): bool => self::canManage($record)),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Penjagaan yang sama seperti tombolnya, tapi di sisi halaman — supaya
     * alamat sunting yang diketik langsung ikut tertutup, bukan cuma tombolnya
     * yang hilang dari tabel.
     */
    public static function canEdit(Model $record): bool
    {
        return static::canManage($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManage($record);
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
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
