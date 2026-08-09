<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\AcademicCalendarEventResource\Pages;
use App\Models\AcademicCalendarEvent;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kalender Pendidikan — sumber "Reminder Kalender Akademik" dan
 * "Reminder Kajian" pada dashboard.
 */
class AcademicCalendarEventResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = AcademicCalendarEvent::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Kegiatan Kalender';

    protected static ?string $pluralModelLabel = 'Kalender Pendidikan';

    protected static ?int $navigationSort = 11;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Kegiatan')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Kegiatan')
                            ->required()
                            ->maxLength(255)
                            ->columnSpan(2),
                        Forms\Components\TextInput::make('code')
                            ->label('Kode Kegiatan')
                            ->placeholder('AKD-001')
                            ->maxLength(50)
                            ->helperText('Dipakai importer untuk mengenali baris yang sama.'),
                        Forms\Components\Select::make('category')
                            ->label('Kategori')
                            ->options(AcademicCalendarEvent::categoryOptions())
                            ->default('Kegiatan')
                            ->required()
                            ->native(false)
                            // Kategori bebas: berkas impor boleh membawa istilah baru.
                            ->allowHtml(false)
                            ->searchable(),
                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Pendidikan')
                            ->placeholder('2026/2027')
                            ->default(fn (): string => now()->month >= 7
                                ? now()->year.'/'.(now()->year + 1)
                                : (now()->year - 1).'/'.now()->year)
                            ->required()
                            ->maxLength(20),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(AcademicCalendarEvent::statusOptions())
                            ->default('aktif')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Tanggal Mulai')
                            ->required()
                            ->live(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Tanggal Selesai')
                            ->required()
                            ->afterOrEqual('start_date')
                            ->helperText('Isi sama dengan tanggal mulai bila kegiatan sehari.'),
                        Forms\Components\TimePicker::make('start_time')
                            ->label('Jam Mulai')
                            ->seconds(false),
                        Forms\Components\TimePicker::make('end_time')
                            ->label('Jam Selesai')
                            ->seconds(false),
                        Forms\Components\TextInput::make('person_in_charge')
                            ->label('Penanggung Jawab')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('location')
                            ->label('Lokasi')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Keterangan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Reminder')
                    ->description('Menentukan kapan kegiatan ini muncul sebagai pengingat di dashboard.')
                    ->columns(4)
                    ->schema([
                        Forms\Components\Toggle::make('remind_7')
                            ->label('H-7')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\Toggle::make('remind_3')
                            ->label('H-3')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\Toggle::make('remind_1')
                            ->label('H-1')
                            ->default(true)
                            ->inline(false),
                        Forms\Components\TextInput::make('wa_group')
                            ->label('Grup WA')
                            ->maxLength(255)
                            ->helperText('Opsional.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Tanggal')
                    ->state(fn (AcademicCalendarEvent $record): string => $record->date_label)
                    ->description(fn (AcademicCalendarEvent $record): string => $record->countdown_label)
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Kegiatan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (AcademicCalendarEvent $record): ?string => $record->code)
                    ->wrap(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Ujian' => 'danger',
                        'Libur', 'Libur/Peringatan' => 'warning',
                        'Keagamaan', AcademicCalendarEvent::KATEGORI_KAJIAN => 'success',
                        'Akademik' => 'info',
                        default => 'gray',
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('reminder')
                    ->label('Reminder')
                    ->state(fn (AcademicCalendarEvent $record): string => implode(' ', array_filter([
                        $record->remind_7 ? 'H-7' : null,
                        $record->remind_3 ? 'H-3' : null,
                        $record->remind_1 ? 'H-1' : null,
                    ])) ?: 'Tidak ada')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('person_in_charge')
                    ->label('Penanggung Jawab')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => AcademicCalendarEvent::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === 'aktif' ? 'success' : 'gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(fn (): array => AcademicCalendarEvent::query()
                        ->distinct()
                        ->orderBy('category')
                        ->pluck('category', 'category')
                        ->all()),
                Tables\Filters\SelectFilter::make('academic_year')
                    ->label('Tahun Pendidikan')
                    ->options(fn (): array => AcademicCalendarEvent::query()
                        ->distinct()
                        ->orderByDesc('academic_year')
                        ->pluck('academic_year', 'academic_year')
                        ->all()),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(AcademicCalendarEvent::statusOptions()),
                Tables\Filters\Filter::make('mendatang')
                    ->label('Hanya yang belum lewat')
                    ->query(fn (Builder $query): Builder => $query->mendatang()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_date');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAcademicCalendarEvents::route('/'),
            'create' => Pages\CreateAcademicCalendarEvent::route('/create'),
            'edit' => Pages\EditAcademicCalendarEvent::route('/{record}/edit'),
        ];
    }
}
