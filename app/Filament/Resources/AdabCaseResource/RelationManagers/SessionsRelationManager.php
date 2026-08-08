<?php

namespace App\Filament\Resources\AdabCaseResource\RelationManagers;

use App\Models\AdabSession;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Riwayat sesi pembinaan pada satu berkas Klinik Adab.
 */
class SessionsRelationManager extends RelationManager
{
    protected static string $relationship = 'sessions';

    protected static ?string $title = 'Riwayat Sesi Pembinaan';

    protected static ?string $modelLabel = 'Sesi';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\DatePicker::make('held_on')
                    ->label('Tanggal Sesi')
                    ->default(now())
                    ->required(),
                Forms\Components\Select::make('progress')
                    ->label('Perkembangan')
                    ->options(AdabSession::progressOptions())
                    ->placeholder('Belum dinilai')
                    ->native(false),
                Forms\Components\TextInput::make('topic')
                    ->label('Materi / Fokus Sesi')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Select::make('conducted_by')
                    ->label('Dibimbing Oleh')
                    ->relationship('conductor', 'name',
                        fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                    ->searchable()
                    ->preload()
                    ->default(fn () => auth()->id()),
                Forms\Components\Textarea::make('notes')
                    ->label('Catatan Sesi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('topic')
            ->columns([
                Tables\Columns\TextColumn::make('held_on')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('topic')
                    ->label('Materi / Fokus')
                    ->searchable()
                    ->wrap()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('progress')
                    ->label('Perkembangan')
                    ->badge()
                    ->placeholder('—')
                    ->formatStateUsing(fn (?string $state): string => AdabSession::progressOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'membaik' => 'success',
                        'menurun' => 'danger',
                        'tetap' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Catatan')
                    ->limit(50)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('conductor.name')
                    ->label('Pembimbing')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Catat Sesi'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('held_on', 'desc');
    }
}
