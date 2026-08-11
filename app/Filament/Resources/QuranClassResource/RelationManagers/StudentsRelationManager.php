<?php

namespace App\Filament\Resources\QuranClassResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Santri yang tergabung dalam satu halaqah Qur'an.
 */
class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $title = 'Santri Halaqah';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('roll_number')
                ->label('No. Urut')
                ->numeric()
                ->minValue(1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('roll_number')
                    ->label('No. Urut')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Santri')
                    ->searchable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable(),
                Tables\Columns\TextColumn::make('gender')
                    ->label('L/P')
                    ->formatStateUsing(fn (?string $state): string => $state === 'P' ? 'P' : 'L')
                    ->badge(),
            ])
            ->defaultSort('roll_number')
            ->headerActions([
                Tables\Actions\AttachAction::make()
                    ->label('Tambah Santri')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'nis'])
                    ->form(fn (Tables\Actions\AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Forms\Components\TextInput::make('roll_number')
                            ->label('No. Urut')
                            ->numeric()
                            ->minValue(1),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('No. Urut'),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }
}
