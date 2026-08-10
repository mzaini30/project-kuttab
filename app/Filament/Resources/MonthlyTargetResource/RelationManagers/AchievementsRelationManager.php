<?php

namespace App\Filament\Resources\MonthlyTargetResource\RelationManagers;

use App\Models\MonthlyTargetStudent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Capaian tiap santri pada bulan berjalan — sepadan tabel pada berkas
 * "Laporan Capaian Kelas Qur'an": Tahsin dan Tahfidz masing-masing punya
 * target, capaian, dan keterangannya sendiri.
 */
class AchievementsRelationManager extends RelationManager
{
    protected static string $relationship = 'achievements';

    protected static ?string $title = 'Capaian Santri';

    protected static ?string $modelLabel = 'Capaian';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->label('Santri')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Fieldset::make('Tahsin')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('tahsin_target')
                            ->label('Target')
                            ->placeholder('mis. Ummi 6')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('tahsin_achievement')
                            ->label('Capaian')
                            ->placeholder('mis. Ummi 3 Hal 36')
                            ->maxLength(255),
                        Forms\Components\Select::make('tahsin_status')
                            ->label('Keterangan')
                            ->options(MonthlyTargetStudent::statusOptions())
                            ->default('belum')
                            ->required()
                            ->native(false),
                    ]),
                Forms\Components\Fieldset::make('Tahfidz')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('tahfidz_target')
                            ->label('Target')
                            ->placeholder('mis. Asy Syams')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('tahfidz_achievement')
                            ->label('Capaian')
                            ->placeholder('mis. Al Fajr')
                            ->maxLength(255),
                        Forms\Components\Select::make('tahfidz_status')
                            ->label('Keterangan')
                            ->options(MonthlyTargetStudent::statusOptions())
                            ->default('belum')
                            ->required()
                            ->native(false),
                    ]),
                Forms\Components\Textarea::make('note')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with('student'))
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    // Kolom "KUTTAB" pada berkas rekap; santri satu halaqah
                    // bisa berasal dari kelas akademik yang berbeda-beda.
                    ->description(fn (MonthlyTargetStudent $record): string => $record->kuttabLabel()),
                Tables\Columns\TextColumn::make('tahsin_target')
                    ->label('Tahsin — Target')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('tahsin_achievement')
                    ->label('Tahsin — Capaian')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('tahsin_status')
                    ->label('Tahsin — Ket.')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => MonthlyTargetStudent::statusLabel($state))
                    ->color(fn (?string $state): string => static::warnaStatus($state)),
                Tables\Columns\TextColumn::make('tahfidz_target')
                    ->label('Tahfidz — Target')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('tahfidz_achievement')
                    ->label('Tahfidz — Capaian')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('tahfidz_status')
                    ->label('Tahfidz — Ket.')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => MonthlyTargetStudent::statusLabel($state))
                    ->color(fn (?string $state): string => static::warnaStatus($state)),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('tahsin_status')
                    ->label('Keterangan Tahsin')
                    ->options(MonthlyTargetStudent::statusOptions()),
                Tables\Filters\SelectFilter::make('tahfidz_status')
                    ->label('Keterangan Tahfidz')
                    ->options(MonthlyTargetStudent::statusOptions()),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Capaian')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['recorded_by'] ??= auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['recorded_by'] = auth()->id();

                        return $data;
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id');
    }

    protected static function warnaStatus(?string $status): string
    {
        return match ($status) {
            'terlampaui' => 'success',
            'tercapai' => 'info',
            default => 'warning',
        };
    }
}
