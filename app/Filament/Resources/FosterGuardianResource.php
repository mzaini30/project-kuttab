<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\FosterGuardianResource\Pages;
use App\Filament\Resources\FosterGuardianResource\RelationManagers;
use App\Models\FosterGuardian;
use App\Models\FosterSponsorship;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Data Wali Asuh — donatur program GOTAPS.
 */
class FosterGuardianResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = FosterGuardian::class;

    protected static ?string $navigationIcon = 'heroicon-o-hand-raised';

    protected static ?string $navigationGroup = 'Humas';

    protected static ?string $modelLabel = 'Wali Asuh';

    protected static ?string $pluralModelLabel = 'Data Wali Asuh';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas Wali Asuh')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Wali Asuh')
                            ->default(fn (): string => FosterGuardian::nextCode())
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('type')
                            ->label('Jenis')
                            ->options(FosterGuardian::typeOptions())
                            ->default('individu')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(FosterGuardian::statusOptions())
                            ->default('aktif')
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('phone')
                            ->label('No. WhatsApp')
                            ->tel()
                            ->maxLength(30)
                            ->helperText('Dipakai untuk reminder WA. Boleh format 08xx atau 62xx.'),
                        Forms\Components\TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('city')
                            ->label('Kota')
                            ->maxLength(100),
                        Forms\Components\DatePicker::make('joined_at')
                            ->label('Bergabung Sejak')
                            ->default(now()),
                        Forms\Components\Textarea::make('address')
                            ->label('Alamat')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Komitmen Pembiayaan')
                    ->description('Nominal rencana. Angka yang benar-benar dibayarkan dicatat pada Laporan Pembiayaan.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('pledge_amount')
                            ->label('Nominal Komitmen')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp'),
                        Forms\Components\Select::make('pledge_cycle')
                            ->label('Siklus Komitmen')
                            ->options(FosterSponsorship::cycleOptions())
                            ->default('bulanan')
                            ->required()
                            ->native(false),
                        Forms\Components\Toggle::make('is_anonymous')
                            ->label('Rahasiakan Nama (Hamba Allah)')
                            ->helperText('Nama disamarkan pada laporan yang dibagikan keluar.')
                            ->inline(false),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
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
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (FosterGuardian $record): ?string => $record->is_anonymous ? 'Ditampilkan sebagai "Hamba Allah"' : null),
                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterGuardian::typeOptions()[$state] ?? (string) $state)
                    ->color('info'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('No. WA')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('sponsorships_count')
                    ->label('Santri Diasuh')
                    ->counts('sponsorships')
                    ->badge()
                    ->color('success')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('pledge_amount')
                    ->label('Komitmen')
                    ->money('IDR')
                    ->placeholder('—')
                    ->description(fn (FosterGuardian $record): ?string => $record->pledge_amount
                        ? (FosterSponsorship::cycleOptions()[$record->pledge_cycle] ?? null)
                        : null)
                    ->sortable(),
                Tables\Columns\TextColumn::make('contributions_sum_amount')
                    ->label('Total Terkumpul')
                    ->sum('contributions', 'amount')
                    ->money('IDR')
                    ->placeholder('Rp0'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterGuardian::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === 'aktif' ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('joined_at')
                    ->label('Bergabung')
                    ->date('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(FosterGuardian::statusOptions()),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(FosterGuardian::typeOptions()),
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

    public static function getRelations(): array
    {
        return [
            RelationManagers\SponsorshipsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFosterGuardians::route('/'),
            'create' => Pages\CreateFosterGuardian::route('/create'),
            'edit' => Pages\EditFosterGuardian::route('/{record}/edit'),
        ];
    }
}
