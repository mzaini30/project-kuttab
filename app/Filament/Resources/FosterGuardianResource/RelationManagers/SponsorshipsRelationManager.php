<?php

namespace App\Filament\Resources\FosterGuardianResource\RelationManagers;

use App\Models\FosterSponsorship;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Santri yang ditanggung satu wali asuh, dikelola langsung dari halaman wali asuh.
 */
class SponsorshipsRelationManager extends RelationManager
{
    protected static string $relationship = 'sponsorships';

    protected static ?string $title = 'Santri yang Diasuh';

    protected static ?string $modelLabel = 'Santri Asuh';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->label('Santri Penerima')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('amount')
                    ->label('Nominal per Siklus')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required(),
                Forms\Components\Select::make('cycle')
                    ->label('Siklus')
                    ->options(FosterSponsorship::cycleOptions())
                    ->default('bulanan')
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('due_day')
                    ->label('Tanggal Jatuh Tempo')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(28)
                    ->default(10)
                    ->helperText('Maksimal 28 agar tetap valid di bulan Februari.'),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(FosterSponsorship::statusOptions())
                    ->default('aktif')
                    ->required()
                    ->native(false),
                Forms\Components\DatePicker::make('start_date')
                    ->label('Mulai')
                    ->default(now())
                    ->required(),
                Forms\Components\DatePicker::make('end_date')
                    ->label('Selesai')
                    ->helperText('Kosongkan bila berjalan terus.'),
                Forms\Components\Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            // Setoran ikut dimuat agar kolom "Siklus Berjalan" tidak menembak query per baris.
            ->modifyQueryUsing(fn ($query) => $query->with('contributions'))
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cycle')
                    ->label('Siklus')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterSponsorship::cycleOptions()[$state] ?? (string) $state)
                    ->color('gray'),
                Tables\Columns\TextColumn::make('period_status')
                    ->label('Siklus Berjalan')
                    ->state(fn (FosterSponsorship $record): string => $record->outstandingInPeriod() === 0
                        ? 'Lunas'
                        : 'Kurang Rp'.number_format((float) $record->outstandingInPeriod(), 0, ',', '.'))
                    ->badge()
                    ->color(fn (FosterSponsorship $record): string => $record->outstandingInPeriod() === 0 ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Mulai')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => FosterSponsorship::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'aktif' => 'success',
                        'tertunda' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Santri Asuh')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['created_by'] ??= auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('start_date', 'desc');
    }
}
