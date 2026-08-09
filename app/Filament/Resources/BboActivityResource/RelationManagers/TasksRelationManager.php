<?php

namespace App\Filament\Resources\BboActivityResource\RelationManagers;

use App\Models\BboTask;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Kolom "Catatan Ustadz Ustadzah" — satu baris di sini menjadi satu kolom
 * tabel pada lembar cetak.
 */
class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';

    protected static ?string $title = 'Catatan Ustadz Ustadzah';

    protected static ?string $modelLabel = 'Kolom Tugas';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('heading')
                    ->label('Judul Kolom')
                    ->placeholder('mis. Adab, Bahasa Indonesia, Hadits dan Doa')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('subject_id')
                    ->label('Mapel Terkait')
                    ->relationship('subject', 'name')
                    ->searchable()
                    ->preload()
                    ->placeholder('Tidak menunjuk mapel terdaftar')
                    ->helperText('Opsional — judul kolom pada lembar tidak selalu sama dengan mapel resmi.'),
                Forms\Components\Textarea::make('tasks')
                    ->label('Daftar Tugas')
                    ->rows(8)
                    ->required()
                    ->helperText(new HtmlString(
                        'Satu butir per baris; penomoran dibuat otomatis saat dicetak. '
                        .'Awali baris dengan <code>-</code> untuk kalimat tanpa nomor (judul/instruksi), '
                        .'atau <code>[]</code> untuk kotak centang.'
                    ))
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Urutan Kolom')
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('heading')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('heading')
                    ->label('Kolom')
                    ->weight('medium')
                    ->searchable(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mapel')
                    ->placeholder('—')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Butir Tugas')
                    ->state(fn (BboTask $record): int => $record->taskCount())
                    ->badge()
                    ->color('info')
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('tasks')
                    ->label('Isi')
                    ->limit(60)
                    ->wrap(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Tambah Kolom'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('sort_order');
    }
}
