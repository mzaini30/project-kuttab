<?php

namespace App\Filament\Resources\TeacherAttendanceResource\RelationManagers;

use App\Models\TeacherAttendanceDay;
use App\Models\TeacherAttendancePeriod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

/**
 * Baris harian Jurnal Kehadiran Asatidzah.
 */
class DaysRelationManager extends RelationManager
{
    protected static string $relationship = 'days';

    protected static ?string $title = 'Hari Kerja';

    protected static ?string $modelLabel = 'Hari';

    protected static ?string $icon = 'heroicon-o-calendar-days';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make()
                    ->columns(4)
                    ->schema([
                        Forms\Components\DatePicker::make('worked_on')
                            ->label('Hari / Tanggal')
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->required()
                            ->default(fn (): string => $this->defaultDate())
                            // Di luar periode, baris tidak akan ikut terhitung
                            // pada rekap dan cetakan lembar ini.
                            ->minDate(fn (): string => $this->period()->period_start->toDateString())
                            ->maxDate(fn (): string => $this->period()->period_end->toDateString())
                            ->live()
                            ->helperText(fn (?string $state): string => $state
                                ? Carbon::parse($state)->translatedFormat('l')
                                : 'Nama hari muncul setelah tanggal dipilih.'),
                        Forms\Components\Select::make('status')
                            ->label('Kehadiran')
                            ->options(TeacherAttendanceDay::STATUSES)
                            ->default('hadir')
                            ->native(false)
                            ->required(),
                        Forms\Components\TimePicker::make('arrived_at')
                            ->label('Tiba')
                            ->seconds(false),
                        Forms\Components\TimePicker::make('left_at')
                            ->label('Pulang')
                            ->seconds(false),
                        Forms\Components\Toggle::make('is_late')
                            ->label('Terlambat')
                            ->helperText('Terhitung terpisah dari izin/sakit — yang terlambat tetap hadir.')
                            ->columnSpanFull(),
                    ]),

                Forms\Components\Section::make('Kegiatan')
                    ->description('Centang kegiatan yang dijalani hari itu. Angka pada baris rekap dihitung dari sini.')
                    ->schema([
                        Forms\Components\CheckboxList::make('activities')
                            ->label('')
                            ->options(TeacherAttendanceDay::activities())
                            ->columns(3),
                    ]),

                Forms\Components\Textarea::make('notes')
                    ->label('Keterangan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('worked_on')
            ->columns([
                Tables\Columns\TextColumn::make('worked_on')
                    ->label('Hari / Tanggal')
                    ->date('d M Y')
                    ->description(fn (TeacherAttendanceDay $record): string => $record->worked_on?->translatedFormat('l') ?? '')
                    ->sortable(),
                Tables\Columns\TextColumn::make('time_label')
                    ->label('Tiba – Pulang')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Kehadiran')
                    ->formatStateUsing(fn (TeacherAttendanceDay $record): string => $record->status_label)
                    ->badge()
                    ->color(fn (string $state): string => $state === 'hadir' ? 'success' : 'warning'),
                Tables\Columns\IconColumn::make('is_late')
                    ->label('Terlambat')
                    ->boolean()
                    ->trueColor('danger')
                    ->falseColor('gray'),
                Tables\Columns\TextColumn::make('activities')
                    ->label('Kegiatan')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (string $state): string => TeacherAttendanceDay::activities()[$state] ?? $state)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('notes')
                    ->label('Keterangan')
                    ->wrap()
                    ->limit(60)
                    ->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\Action::make('siapkanHariKerja')
                    ->label('Siapkan Hari Kerja')
                    ->icon('heroicon-o-squares-plus')
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('Membuat baris kosong untuk setiap Senin s.d. Jumat sepanjang periode ini. Hari yang sudah ada tidak diubah.')
                    ->action(fn () => $this->siapkanHariKerja()),
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Hari')
                    ->modalWidth('3xl'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('Isi')
                    ->modalWidth('3xl'),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('worked_on')
            ->emptyStateHeading('Belum ada hari kerja')
            ->emptyStateDescription('Gunakan "Siapkan Hari Kerja" untuk membuat baris Senin s.d. Jumat sepanjang periode.');
    }

    protected function period(): TeacherAttendancePeriod
    {
        /** @var TeacherAttendancePeriod $period */
        $period = $this->getOwnerRecord();

        return $period;
    }

    /**
     * Tanggal awal saat menambah hari: hari ini bila masih dalam periode,
     * selain itu hari pertama periode.
     */
    protected function defaultDate(): string
    {
        $period = $this->period();
        $today = now()->startOfDay();

        return $today->between($period->period_start, $period->period_end)
            ? $today->toDateString()
            : $period->period_start->toDateString();
    }

    /**
     * Buat baris kosong untuk tiap Senin–Jumat sepanjang periode.
     */
    protected function siapkanHariKerja(): void
    {
        $period = $this->period();
        $existing = $period->days()->pluck('worked_on')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->all();

        $created = 0;
        $cursor = $period->period_start->copy();

        while ($cursor->lte($period->period_end)) {
            if ($cursor->isWeekday() && ! in_array($cursor->toDateString(), $existing, true)) {
                $period->days()->create(['worked_on' => $cursor->toDateString()]);
                $created++;
            }

            $cursor->addDay();
        }

        Notification::make()
            ->title($created > 0
                ? "{$created} hari kerja disiapkan."
                : 'Seluruh hari kerja periode ini sudah ada.')
            ->color($created > 0 ? 'success' : 'warning')
            ->send();
    }
}
