<?php

namespace App\Filament\Ortu\Widgets;

use App\Models\Bill;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class OrtuChildrenBills extends BaseWidget
{
    protected static ?string $heading = 'Tagihan Anak';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $childIds = auth()->user()->children()->pluck('students.id');

        return $table
            ->query(
                Bill::query()
                    ->with(['student', 'feeType'])
                    ->whereIn('student_id', $childIds)
            )
            ->defaultSort('due_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Anak')
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('feeType.name')
                    ->label('Jenis Biaya')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('label')
                    ->label('Periode / Judul'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR'),
                Tables\Columns\TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date(),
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
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(Bill::statusOptions()),
            ]);
    }
}
