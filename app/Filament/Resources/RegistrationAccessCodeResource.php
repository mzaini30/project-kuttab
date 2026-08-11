<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\RegistrationAccessCodeResource\Pages;
use App\Models\RegistrationAccessCode;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class RegistrationAccessCodeResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = RegistrationAccessCode::class;

    protected static ?string $navigationIcon = 'heroicon-o-key';

    protected static ?string $navigationGroup = 'Penerimaan Santri Baru';

    protected static ?string $modelLabel = 'Kode Akses Pendaftaran';

    protected static ?string $pluralModelLabel = 'Kode Akses Pendaftaran';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Kode Akses')
                    ->description('Buat kode setelah calon santri membayar biaya pendaftaran, lalu kirimkan lewat WhatsApp.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Kode')
                            ->default(fn (): string => RegistrationAccessCode::generateUniqueCode())
                            ->required()
                            ->maxLength(32)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?RegistrationAccessCode $record): bool => $record !== null)
                            ->dehydrated()
                            ->helperText('Dibuat otomatis, tidak bisa diubah setelah disimpan.'),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(RegistrationAccessCode::statusOptions())
                            ->default('aktif')
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('calon_nama')
                            ->label('Nama Calon Santri')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('calon_wa')
                            ->label('No. WhatsApp Calon Santri')
                            ->tel()
                            ->maxLength(32)
                            ->helperText('Diisi format 62..., dipakai tombol kirim WA di tabel.'),
                        Forms\Components\DatePicker::make('expires_at')
                            ->label('Berlaku Sampai')
                            ->helperText('Kosongkan bila tidak ada batas waktu.'),
                        Forms\Components\Textarea::make('note')
                            ->label('Catatan')
                            ->placeholder('mis. bukti transfer, nominal, tanggal bayar')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Kode')
                    ->weight('bold')
                    ->copyable()
                    ->copyMessage('Kode disalin')
                    ->searchable(),
                Tables\Columns\TextColumn::make('calon_nama')
                    ->label('Calon Santri')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('calon_wa')
                    ->label('No. WhatsApp')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => RegistrationAccessCode::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'aktif' => 'success',
                        'terpakai' => 'info',
                        'nonaktif' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Berlaku Sampai')
                    ->date('d M Y')
                    ->placeholder('Tanpa batas'),
                Tables\Columns\TextColumn::make('used_at')
                    ->label('Dipakai Pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Dibuat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(RegistrationAccessCode::statusOptions()),
            ])
            ->actions([
                Tables\Actions\Action::make('kirim_wa')
                    ->label('Kirim WA')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->visible(fn (RegistrationAccessCode $record): bool => filled($record->calon_wa))
                    ->url(fn (RegistrationAccessCode $record): string => 'https://wa.me/'.preg_replace('/\D/', '', (string) $record->calon_wa)
                        .'?text='.urlencode("Assalamu'alaikum, berikut kode akses formulir pendaftaran santri baru: {$record->code}. Silakan buka ".route('ppdb.gate')." dan masukkan kode ini."))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRegistrationAccessCodes::route('/'),
            'create' => Pages\CreateRegistrationAccessCode::route('/create'),
            'edit' => Pages\EditRegistrationAccessCode::route('/{record}/edit'),
        ];
    }
}
