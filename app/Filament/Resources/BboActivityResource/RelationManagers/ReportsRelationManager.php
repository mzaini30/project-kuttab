<?php

namespace App\Filament\Resources\BboActivityResource\RelationManagers;

use App\Models\BboReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Laporan orang tua atas satu kegiatan BBO.
 */
class ReportsRelationManager extends RelationManager
{
    protected static string $relationship = 'reports';

    protected static ?string $title = 'Laporan Orang Tua';

    protected static ?string $modelLabel = 'Laporan';

    public function form(Form $form): Form
    {
        return $form
            ->columns(2)
            ->schema([
                Forms\Components\Select::make('student_id')
                    ->label('Santri')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(BboReport::statusOptions())
                    ->default('belum')
                    ->required()
                    ->native(false)
                    ->live(),
                Forms\Components\DatePicker::make('done_on')
                    ->label('Tanggal Dikerjakan')
                    ->visible(fn (Forms\Get $get): bool => $get('status') === 'sudah'),
                Forms\Components\Textarea::make('parent_note')
                    ->label('Catatan Orang Tua')
                    ->rows(3)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('proof_path')
                    ->label('Foto / Bukti')
                    ->directory('bbo/bukti')
                    ->image()
                    ->downloadable()
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('tutor_note')
                    ->label('Tanggapan Guru')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => BboReport::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'sudah' => 'success',
                        'tidak_bisa' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('done_on')
                    ->label('Dikerjakan')
                    ->date('d M Y')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('parent_note')
                    ->label('Catatan Orang Tua')
                    ->placeholder('Belum ada')
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('tutor_note')
                    ->label('Tanggapan Guru')
                    ->placeholder('—')
                    ->limit(40)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(BboReport::statusOptions()),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Laporan')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['reported_by'] ??= auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['reported_by'] = auth()->id();

                        return $data;
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id');
    }
}
