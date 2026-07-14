<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SppPaymentResource\Pages;
use App\Models\SppPayment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SppPaymentResource extends Resource
{
    protected static ?string $model = SppPayment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Keuangan';

    protected static ?string $modelLabel = 'Pembayaran SPP';

    protected static ?string $pluralModelLabel = 'Pembayaran SPP';

    protected static ?int $navigationSort = 1;

    /** @return array<int, string> */
    public static function monthOptions(): array
    {
        return [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
    }

    /** @return array<string, string> */
    public static function statusOptions(): array
    {
        return [
            'unpaid' => 'Belum Bayar',
            'pending' => 'Menunggu Verifikasi',
            'paid' => 'Lunas',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Tagihan SPP')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Siswa')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('period_month')
                            ->label('Bulan')
                            ->options(self::monthOptions())
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('period_year')
                            ->label('Tahun')
                            ->numeric()
                            ->default((int) now()->year)
                            ->required(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Nominal')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(150000)
                            ->required(),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(self::statusOptions())
                            ->default('unpaid')
                            ->required()
                            ->live()
                            ->native(false),
                        Forms\Components\DatePicker::make('paid_at')
                            ->label('Tanggal Bayar')
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'paid'),
                        Forms\Components\TextInput::make('method')
                            ->label('Metode Pembayaran')
                            ->placeholder('tunai / transfer')
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'paid'),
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
                    ->label('Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('period_month')
                    ->label('Periode')
                    ->formatStateUsing(fn (SppPayment $record): string => $record->period_label),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR', locale: 'id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'paid' => 'success',
                        'pending' => 'warning',
                        'unpaid' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Tgl Bayar')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::statusOptions()),
                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name')
                    ->searchable(),
            ])
            ->actions([
                // Aksi cepat menandai SPP lunas
                Tables\Actions\Action::make('markPaid')
                    ->label('Tandai Lunas')
                    ->icon('heroicon-m-check-circle')
                    ->color('success')
                    ->visible(fn (SppPayment $record): bool => $record->status !== 'paid')
                    ->requiresConfirmation()
                    ->action(function (SppPayment $record): void {
                        $record->update([
                            'status' => 'paid',
                            'paid_at' => now(),
                            'method' => $record->method ?? 'tunai',
                            'recorded_by' => auth()->id(),
                        ]);
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListSppPayments::route('/'),
            'create' => Pages\CreateSppPayment::route('/create'),
            'edit' => Pages\EditSppPayment::route('/{record}/edit'),
        ];
    }
}
