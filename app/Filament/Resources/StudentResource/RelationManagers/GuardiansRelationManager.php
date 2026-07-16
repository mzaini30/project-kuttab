<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Models\Guardian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class GuardiansRelationManager extends RelationManager
{
    protected static string $relationship = 'guardians';

    protected static ?string $title = 'Orang Tua / Wali';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('type')
                    ->label('Status')
                    ->options(Guardian::typeOptions())
                    ->default('ayah')
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('name')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('nik')
                    ->label('NIK')
                    ->maxLength(32),
                Forms\Components\TextInput::make('phone')
                    ->label('No. HP')
                    ->tel()
                    ->maxLength(32),
                Forms\Components\TextInput::make('occupation')
                    ->label('Pekerjaan')
                    ->maxLength(255),
                Forms\Components\Select::make('income_range')
                    ->label('Penghasilan')
                    ->options([
                        '< 3.000.000' => '< Rp 3.000.000',
                        '3.000.000 - 5.000.000' => 'Rp 3.000.000 - 5.000.000',
                        '5.000.000 - 10.000.000' => 'Rp 5.000.000 - 10.000.000',
                        '> 10.000.000' => '> Rp 10.000.000',
                    ])
                    ->native(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Guardian::typeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'ayah' => 'info',
                        'ibu' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('name')->label('Nama'),
                Tables\Columns\TextColumn::make('phone')->label('No. HP'),
                Tables\Columns\TextColumn::make('occupation')->label('Pekerjaan'),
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
