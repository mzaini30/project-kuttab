<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\AdabCaseResource\Pages;
use App\Filament\Resources\AdabCaseResource\RelationManagers;
use App\Models\AdabCase;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Klinik Adab — berkas pembinaan adab santri, dari temuan sampai tuntas.
 *
 * Berbeda dari Buku Kasus yang sekadar mencatat kejadian: satu baris di sini
 * hidup sepanjang pembinaan berlangsung, dengan riwayat sesinya.
 */
class AdabCaseResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = AdabCase::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $navigationGroup = 'Kesiswaan';

    protected static ?string $modelLabel = 'Berkas Pembinaan';

    protected static ?string $pluralModelLabel = 'Klinik Adab';

    protected static ?int $navigationSort = 3;

    /**
     * Jumlah berkas yang belum tuntas.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->berjalan()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Temuan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('category')
                            ->label('Aspek Adab')
                            ->options(AdabCase::categoryOptions())
                            ->default('lainnya')
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('finding')
                            ->label('Temuan')
                            ->helperText('Perilaku yang perlu dibina, ditulis apa adanya tanpa melabeli santri.')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('plan')
                            ->label('Rencana Pembinaan')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Pembinaan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('coach_id')
                            ->label('Ustadz/Ustadzah Pembina')
                            ->relationship('coach', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload()
                            // Di panel guru, pembina terkunci ke akun yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(AdabCase::statusOptions())
                            ->default('dalam_pembinaan')
                            ->required()
                            ->native(false)
                            ->live(),
                        Forms\Components\DatePicker::make('started_on')
                            ->label('Mulai Dibina')
                            ->default(now())
                            ->required(),
                        Forms\Components\DatePicker::make('resolved_on')
                            ->label('Dinyatakan Tuntas')
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'tuntas'),
                        Forms\Components\Textarea::make('outcome')
                            ->label('Kesimpulan')
                            ->rows(3)
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'tuntas')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'coach']))
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('category')
                    ->label('Aspek Adab')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => AdabCase::categoryOptions()[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('finding')
                    ->label('Temuan')
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('coach.name')
                    ->label('Pembina')
                    ->placeholder('Belum ditunjuk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('sessions_count')
                    ->label('Sesi')
                    ->counts('sessions')
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AdabCase::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'tuntas' => 'success',
                        'dipantau' => 'info',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('started_on')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('resolved_on')
                    ->label('Tuntas')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(AdabCase::statusOptions()),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Aspek Adab')
                    ->options(AdabCase::categoryOptions()),
                Tables\Filters\SelectFilter::make('coach_id')
                    ->label('Pembina')
                    ->relationship('coach', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('resolve')
                    ->label('Tuntaskan')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (AdabCase $record): bool => ! $record->isResolved() && ! self::isOrtuPanel())
                    ->form([
                        Forms\Components\Textarea::make('outcome')
                            ->label('Kesimpulan Pembinaan')
                            ->rows(3)
                            ->required(),
                        Forms\Components\DatePicker::make('resolved_on')
                            ->label('Tanggal Tuntas')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(fn (AdabCase $record, array $data) => $record->update([
                        'status' => 'tuntas',
                        'outcome' => $data['outcome'],
                        'resolved_on' => $data['resolved_on'],
                    ])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('started_on', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Panel guru: hanya berkas yang dibina sendiri.
        if ($user && ! $user->isSuperAdmin() && self::isGuruPanel()) {
            return $query->where('coach_id', $user->id);
        }

        // Panel ortu: hanya berkas anaknya.
        if ($user && ! $user->isSuperAdmin() && self::isOrtuPanel()) {
            return $query->whereIn('student_id', $user->childrenIds());
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SessionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAdabCases::route('/'),
            'create' => Pages\CreateAdabCase::route('/create'),
            'edit' => Pages\EditAdabCase::route('/{record}/edit'),
        ];
    }
}
