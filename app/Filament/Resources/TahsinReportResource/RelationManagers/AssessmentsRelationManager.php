<?php

namespace App\Filament\Resources\TahsinReportResource\RelationManagers;

use App\Models\TahsinAssessment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AssessmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assessments';

    protected static ?string $title = 'Aspek Penilaian';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('aspect')
                    ->label('Aspek')
                    ->options(array_combine(TahsinAssessment::aspectOptions(), TahsinAssessment::aspectOptions()))
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('score')
                    ->label('Nilai (0-100)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100),
                Forms\Components\TextInput::make('predikat')
                    ->label('Predikat')
                    ->placeholder('Mumtaz / Jayyid')
                    ->maxLength(50),
                Forms\Components\Textarea::make('note')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('aspect')
            ->columns([
                Tables\Columns\TextColumn::make('aspect')->label('Aspek'),
                Tables\Columns\TextColumn::make('score')->label('Nilai')->badge(),
                Tables\Columns\TextColumn::make('predikat')->label('Predikat'),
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
