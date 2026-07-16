<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\BillResource\Pages;
use App\Models\Bill;
use App\Models\FeeType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BillResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Bill::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Keuangan';

    protected static ?string $modelLabel = 'Tagihan';

    protected static ?string $pluralModelLabel = 'Tagihan';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        // Pakai getEloquentQuery agar hitungan ikut scoping panel (mis. ortu = anaknya).
        return (string) static::getEloquentQuery()->where('status', 'unpaid')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Tagihan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('fee_type_id')
                            ->label('Jenis Biaya')
                            ->relationship('feeType', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                $fee = $state ? FeeType::find($state) : null;
                                if ($fee?->default_amount) {
                                    $set('amount', $fee->default_amount);
                                }
                            }),
                        Forms\Components\TextInput::make('title')
                            ->label('Judul (untuk biaya sekali/agenda)')
                            ->placeholder('mis. Study Tour Bandung')
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('period_month')
                            ->label('Bulan Periode')
                            ->options(self::monthOptions())
                            ->native(false),
                        Forms\Components\TextInput::make('period_year')
                            ->label('Tahun Periode')
                            ->numeric()
                            ->minValue(2020)
                            ->maxValue(2100),
                        Forms\Components\TextInput::make('amount')
                            ->label('Nominal')
                            ->numeric()
                            ->prefix('Rp')
                            ->required(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label('Jatuh Tempo'),
                    ]),
                Forms\Components\Section::make('Pembayaran')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(Bill::statusOptions())
                            ->default('unpaid')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('method')
                            ->label('Metode')
                            ->options([
                                'tunai' => 'Tunai',
                                'transfer' => 'Transfer',
                            ])
                            ->native(false),
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('Tanggal Bayar'),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('feeType.name')
                    ->label('Jenis Biaya')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('label')
                    ->label('Periode / Judul'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Bill::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'unpaid' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Tgl Bayar')
                    ->date()
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(Bill::statusOptions()),
                Tables\Filters\SelectFilter::make('fee_type_id')
                    ->label('Jenis Biaya')
                    ->relationship('feeType', 'name'),
                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Santri')
                    ->relationship('student', 'name')
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\Action::make('verify')
                    ->label('Tandai Lunas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Bill $record): bool => $record->status !== 'paid' && ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Select::make('method')
                            ->label('Metode Pembayaran')
                            ->options(['tunai' => 'Tunai', 'transfer' => 'Transfer'])
                            ->default('transfer')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('Tanggal Bayar')
                            ->default(now())
                            ->required(),
                    ])
                    ->action(function (Bill $record, array $data): void {
                        $record->update([
                            'status' => 'paid',
                            'paid_at' => $data['paid_at'],
                            'method' => $data['method'],
                            'recorded_by' => auth()->id(),
                        ]);
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('verifyBulk')
                        ->label('Tandai Lunas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (): bool => ! self::isOrtuPanel())
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $records->each(fn (Bill $record) => $record->update([
                                'status' => 'paid',
                                'paid_at' => now(),
                                'method' => $record->method ?? 'transfer',
                                'recorded_by' => auth()->id(),
                            ]));
                        }),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('due_date', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Orang tua hanya melihat tagihan anaknya.
        if ($user && ! $user->isSuperAdmin() && self::isOrtuPanel()) {
            return $query->whereIn('student_id', $user->childrenIds());
        }

        return $query;
    }

    /** @return array<int, string> */
    public static function monthOptions(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBills::route('/'),
            'create' => Pages\CreateBill::route('/create'),
            'edit' => Pages\EditBill::route('/{record}/edit'),
        ];
    }
}
