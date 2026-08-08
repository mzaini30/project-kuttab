<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\FeeTypeResource\Pages;
use App\Models\FeeType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FeeTypeResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = FeeType::class;

    protected static ?string $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationGroup = 'Keuangan';

    protected static ?string $modelLabel = 'Jenis Biaya';

    protected static ?string $pluralModelLabel = 'Jenis Biaya';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nama Jenis Biaya')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('default_amount')
                    ->label('Nominal Default')
                    ->numeric()
                    ->prefix('Rp'),
                Forms\Components\Toggle::make('is_recurring')
                    ->label('Berulang / Bulanan (SPP)')
                    ->helperText('Aktifkan untuk tagihan bulanan seperti SPP.'),
                Forms\Components\Textarea::make('description')
                    ->label('Keterangan')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('default_amount')
                    ->label('Nominal Default')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_recurring')
                    ->label('Bulanan')
                    ->boolean(),
                Tables\Columns\TextColumn::make('bills_count')
                    ->label('Jumlah Tagihan')
                    ->counts('bills')
                    ->badge()
                    ->color('gray'),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFeeTypes::route('/'),
            'create' => Pages\CreateFeeType::route('/create'),
            'edit' => Pages\EditFeeType::route('/{record}/edit'),
        ];
    }
}
