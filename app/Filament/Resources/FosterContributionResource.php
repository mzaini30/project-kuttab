<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\FosterContributionResource\Pages;
use App\Forms\Components\PrivateFileUpload;
use App\Models\FosterContribution;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Laporan Pembiayaan GOTAPS — rekap seluruh setoran wali asuh, bisa
 * dikelompokkan per wali asuh / santri / periode dan diekspor lewat filter.
 */
class FosterContributionResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = FosterContribution::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Humas';

    protected static ?string $modelLabel = 'Setoran Wali Asuh';

    protected static ?string $pluralModelLabel = 'Laporan Pembiayaan';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Setoran')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('foster_sponsorship_id')
                            ->label('Ikatan Asuh')
                            ->relationship(
                                'sponsorship',
                                'id',
                                fn (Builder $query) => $query->with(['fosterGuardian', 'student'])
                            )
                            ->getOptionLabelFromRecordUsing(
                                fn ($record): string => ($record->fosterGuardian?->name ?? '?').' → '.($record->student?->name ?? '?')
                            )
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('period')
                            ->label('Periode Siklus')
                            ->required()
                            ->maxLength(20)
                            ->helperText('Format: 2026-08 (bulanan), 2026-S1 (semester), 2026 (tahunan).'),
                        Forms\Components\TextInput::make('amount')
                            ->label('Nominal')
                            ->numeric()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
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
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with([
                'sponsorship.fosterGuardian',
                'sponsorship.student',
            ]))
            ->columns([
                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('sponsorship.fosterGuardian.name')
                    ->label('Wali Asuh')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('sponsorship.student.name')
                    ->label('Santri Penerima')
                    ->searchable()
                    ->sortable(),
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
                Tables\Columns\TextColumn::make('method')
                    ->label('Metode')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (?string $state): string => FosterContribution::methodOptions()[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('reference')
                    ->label('Referensi')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('recorder.name')
                    ->label('Dicatat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->groups([
                Tables\Grouping\Group::make('sponsorship.fosterGuardian.name')->label('Wali Asuh'),
                Tables\Grouping\Group::make('sponsorship.student.name')->label('Santri Penerima'),
                Tables\Grouping\Group::make('period')->label('Periode'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('foster_guardian')
                    ->label('Wali Asuh')
                    ->relationship('sponsorship.fosterGuardian', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('method')
                    ->label('Metode')
                    ->options(FosterContribution::methodOptions()),
                Tables\Filters\Filter::make('paid_at')
                    ->label('Rentang Tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('sampai')->label('Sampai Tanggal'),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['dari'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '>=', $date))
                        ->when($data['sampai'] ?? null, fn (Builder $q, $date) => $q->whereDate('paid_at', '<=', $date)))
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
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('paid_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFosterContributions::route('/'),
            'create' => Pages\CreateFosterContribution::route('/create'),
            'edit' => Pages\EditFosterContribution::route('/{record}/edit'),
        ];
    }
}
