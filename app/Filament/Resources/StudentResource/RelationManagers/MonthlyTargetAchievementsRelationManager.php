<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use App\Models\MonthlyTarget;
use App\Models\MonthlyTargetStudent;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Riwayat capaian Target Bulanan Qur'an santri — bacaan saja, isian
 * sebenarnya dikelola dari menu Target Bulanan per halaqah.
 */
class MonthlyTargetAchievementsRelationManager extends RelationManager
{
    protected static string $relationship = 'monthlyTargetAchievements';

    protected static ?string $title = 'Riwayat Capaian Qur\'an';

    protected static ?string $modelLabel = 'Capaian';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->modifyQueryUsing(fn ($query) => $query->with('monthlyTarget.quranClass'))
            ->columns([
                Tables\Columns\TextColumn::make('periode')
                    ->label('Periode')
                    ->state(fn (MonthlyTargetStudent $record): string => $record->monthlyTarget?->period_label ?? '—')
                    ->badge()
                    ->color('info')
                    ->sortable(query: fn ($query, string $direction) => $query
                        ->join('monthly_targets', 'monthly_targets.id', '=', 'monthly_target_students.monthly_target_id')
                        ->orderBy('monthly_targets.year', $direction)
                        ->orderBy('monthly_targets.month', $direction)
                        ->select('monthly_target_students.*')),
                Tables\Columns\TextColumn::make('monthlyTarget.quranClass.name')
                    ->label('Halaqah'),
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
            ->headerActions([])
            ->actions([])
            ->bulkActions([])
            ->defaultSort('id', 'desc')
            ->paginated([10, 25, 50]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
