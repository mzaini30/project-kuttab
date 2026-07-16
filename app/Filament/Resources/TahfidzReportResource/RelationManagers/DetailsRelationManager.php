<?php

namespace App\Filament\Resources\TahfidzReportResource\RelationManagers;

use App\Models\TahfidzDetail;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    protected static ?string $title = 'Detail Hafalan';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('surah')
                    ->label('Surah')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('juz')
                    ->label('Juz')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(30),
                Forms\Components\TextInput::make('from_ayah')
                    ->label('Dari Ayat')
                    ->numeric(),
                Forms\Components\TextInput::make('to_ayah')
                    ->label('Sampai Ayat')
                    ->numeric(),
                Forms\Components\TextInput::make('predikat')
                    ->label('Predikat')
                    ->placeholder('Mumtaz / Jayyid Jiddan / Jayyid')
                    ->maxLength(50),
                Forms\Components\Select::make('murojaah_status')
                    ->label('Murojaah')
                    ->options(TahfidzDetail::murojaahOptions())
                    ->native(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('surah')
            ->columns([
                Tables\Columns\TextColumn::make('surah')->label('Surah'),
                Tables\Columns\TextColumn::make('juz')->label('Juz')->badge(),
                Tables\Columns\TextColumn::make('from_ayah')
                    ->label('Ayat')
                    ->formatStateUsing(fn ($state, $record): string => trim(($record->from_ayah ?? '') . ' - ' . ($record->to_ayah ?? ''), ' -')),
                Tables\Columns\TextColumn::make('predikat')->label('Predikat'),
                Tables\Columns\TextColumn::make('murojaah_status')
                    ->label('Murojaah')
                    ->badge()
                    ->formatStateUsing(fn ($state): string => TahfidzDetail::murojaahOptions()[$state] ?? '—')
                    ->color(fn ($state): string => match ($state) {
                        'lancar' => 'success',
                        'cukup' => 'warning',
                        'kurang' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }
}
