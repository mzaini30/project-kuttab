<?php

namespace App\Filament\Resources\ReportCardResource\RelationManagers;

use App\Models\Grade;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class GradesRelationManager extends RelationManager
{
    protected static string $relationship = 'grades';

    protected static ?string $title = 'Nilai Mata Pelajaran';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\TextInput::make('score')
                    ->label('Nilai')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(100)
                    ->required(),
                Forms\Components\Textarea::make('note')
                    ->label('Deskripsi Capaian')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            // recordTitleAttribute tidak bisa menembus relasi ('subject.name'),
            // jadi judul modal diambil langsung dari relasinya.
            ->recordTitle(fn (Grade $record): string => $record->subject?->name ?? 'Nilai')
            ->columns([
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('score')
                    ->label('Nilai')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn ($state): string => $state === null ? 'gray' : ($state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger'))),
                Tables\Columns\TextColumn::make('note')
                    ->label('Keterangan')
                    ->limit(40),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Nilai'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
