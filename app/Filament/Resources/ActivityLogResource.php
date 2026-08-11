<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\ActivityLogResource\Pages;
use App\Models\ActivityLog;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Log Aktivitas — jejak perubahan data, hanya bisa dibaca.
 *
 * Sengaja tidak bisa dibuat, diubah, atau dihapus lewat panel: catatan yang
 * bisa disunting tidak ada gunanya sebagai bahan penelusuran.
 */
class ActivityLogResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = ActivityLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Manajemen Pengguna';

    protected static ?string $modelLabel = 'Log Aktivitas';

    protected static ?string $pluralModelLabel = 'Log Aktivitas';

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityLog::actionOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'info',
                    }),
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Jenis Data')
                    ->formatStateUsing(fn (ActivityLog $record): string => $record->subject_name)
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('subject_label')
                    ->label('Data')
                    ->searchable()
                    ->limit(40)
                    ->wrap(),
                Tables\Columns\TextColumn::make('changes')
                    ->label('Perubahan')
                    ->state(fn (ActivityLog $record): string => static::summarizeChanges($record))
                    ->wrap()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->label('Aksi')
                    ->options(ActivityLog::actionOptions()),
                Tables\Filters\SelectFilter::make('subject_type')
                    ->label('Jenis Data')
                    ->options(ActivityLog::subjectNames()),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('periode')
                    ->label('Rentang Waktu')
                    ->form([
                        Forms\Components\DatePicker::make('dari')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai')->label('Sampai Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if ($data['dari'] ?? null) {
                            $indicators[] = 'Dari '.Carbon::parse($data['dari'])->translatedFormat('d M Y');
                        }

                        if ($data['sampai'] ?? null) {
                            $indicators[] = 'Sampai '.Carbon::parse($data['sampai'])->translatedFormat('d M Y');
                        }

                        return $indicators;
                    }),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Ringkasan perubahan yang terbaca sekali lihat, mis.
     * "status: unpaid → paid".
     */
    protected static function summarizeChanges(ActivityLog $record): string
    {
        $changes = $record->changes;

        if (blank($changes)) {
            return '';
        }

        $parts = [];

        foreach ($changes as $field => $pair) {
            $before = static::stringify($pair[0] ?? null);
            $after = static::stringify($pair[1] ?? null);

            $parts[] = "{$field}: {$before} → {$after}";
        }

        // Cukup beberapa kolom pertama; selebihnya diringkas jumlahnya saja.
        if (count($parts) > 3) {
            $sisa = count($parts) - 3;
            $parts = array_slice($parts, 0, 3);
            $parts[] = "…dan {$sisa} kolom lain";
        }

        return implode("\n", $parts);
    }

    protected static function stringify(mixed $value): string
    {
        return match (true) {
            $value === null => '(kosong)',
            is_bool($value) => $value ? 'ya' : 'tidak',
            is_array($value) => '(daftar)',
            default => (string) $value,
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivityLogs::route('/'),
        ];
    }
}
