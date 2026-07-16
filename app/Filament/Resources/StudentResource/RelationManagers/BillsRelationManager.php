<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Models\Bill;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class BillsRelationManager extends RelationManager
{
    protected static string $relationship = 'bills';

    protected static ?string $title = 'Tagihan';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('fee_type_id')
                    ->label('Jenis Biaya')
                    ->relationship('feeType', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('title')
                    ->label('Judul (biaya sekali)')
                    ->maxLength(255),
                Forms\Components\TextInput::make('amount')
                    ->label('Nominal')
                    ->numeric()
                    ->prefix('Rp')
                    ->required(),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(Bill::statusOptions())
                    ->default('unpaid')
                    ->required()
                    ->native(false),
                Forms\Components\DatePicker::make('due_date')->label('Jatuh Tempo'),
                Forms\Components\DatePicker::make('paid_at')->label('Tanggal Bayar'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('feeType.name')
                    ->label('Jenis Biaya')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('label')->label('Periode / Judul'),
                Tables\Columns\TextColumn::make('amount')->label('Nominal')->money('IDR'),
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
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('verify')
                    ->label('Lunas')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Bill $record): bool => $record->status !== 'paid')
                    ->requiresConfirmation()
                    ->action(fn (Bill $record) => $record->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                        'method' => $record->method ?? 'transfer',
                        'recorded_by' => auth()->id(),
                    ])),
                Tables\Actions\EditAction::make(),
            ])
            ->defaultSort('due_date', 'desc');
    }
}
