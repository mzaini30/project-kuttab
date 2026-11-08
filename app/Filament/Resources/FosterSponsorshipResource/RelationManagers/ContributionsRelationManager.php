<?php

namespace App\Filament\Resources\FosterSponsorshipResource\RelationManagers;

use App\Forms\Components\PrivateFileUpload;
use App\Models\FosterContribution;
use App\Models\FosterSponsorship;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Setoran yang sudah diterima untuk satu ikatan asuh.
 */
class ContributionsRelationManager extends RelationManager
{
    protected static string $relationship = 'contributions';

    protected static ?string $title = 'Setoran Diterima';

    protected static ?string $modelLabel = 'Setoran';

    public function form(Form $form): Form
    {
        /** @var FosterSponsorship $sponsorship */
        $sponsorship = $this->getOwnerRecord();

        return $form
            ->columns(2)
            ->schema([
                Forms\Components\TextInput::make('period')
                    ->label('Periode Siklus')
                    ->required()
                    ->maxLength(20)
                    ->default(fn (): string => $sponsorship->periodFor())
                    ->helperText('Format: 2026-08 (bulanan), 2026-S1 (semester), 2026 (tahunan).'),
                Forms\Components\TextInput::make('amount')
                    ->label('Nominal')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->required()
                    ->default(fn (): int => $sponsorship->amount),
                Forms\Components\DatePicker::make('paid_at')
                    ->label('Tanggal Terima')
                    ->default(now())
                    ->required(),
                Forms\Components\Select::make('method')
                    ->label('Metode')
                    ->options(FosterContribution::methodOptions())
                    ->default('transfer')
                    ->required()
                    ->native(false),
                Forms\Components\TextInput::make('reference')
                    ->label('No. Referensi')
                    ->maxLength(255),
                PrivateFileUpload::make('proof_path')
                    ->rules(['extensions:jpg,jpeg,png,webp'])
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->label('Bukti Transfer')
                    ->directory('gotaps/bukti')
                    ->image()
                    ->downloadable(),
                Forms\Components\Textarea::make('note')
                    ->label('Catatan')
                    ->rows(2)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('period')
            ->columns([
                Tables\Columns\TextColumn::make('period')
                    ->label('Periode')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->sortable()
                    ->summarize(Tables\Columns\Summarizers\Sum::make()->label('Total')->money('IDR')),
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Tanggal Terima')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('method')
                    ->label('Metode')
                    ->formatStateUsing(fn (?string $state): string => FosterContribution::methodOptions()[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Referensi')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('recorder.name')
                    ->label('Dicatat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Catat Setoran')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['recorded_by'] ??= auth()->id();

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('paid_at', 'desc');
    }
}
