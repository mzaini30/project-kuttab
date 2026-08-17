<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\FacilityResource\Pages;
use App\Models\Facility;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class FacilityResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = Facility::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Sarana & Prasarana';

    protected static ?string $modelLabel = 'Sarpras';

    protected static ?string $pluralModelLabel = 'Sarana & Prasarana';

    protected static ?int $navigationSort = 1;

    /** @return array<string, string> */
    public static function conditionOptions(): array
    {
        return [
            'good' => 'Baik',
            'minor_damage' => 'Rusak Ringan',
            'broken' => 'Rusak Berat',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Sarpras')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Barang')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('facility_category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nama Kategori')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('description')
                                    ->label('Keterangan'),
                            ]),
                        Forms\Components\TextInput::make('quantity')
                            ->label('Jumlah')
                            ->numeric()
                            ->default(1)
                            ->required(),
                        Forms\Components\Select::make('condition')
                            ->label('Kondisi')
                            ->options(self::conditionOptions())
                            ->default('good')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('acquired_date')
                            ->label('Tanggal Perolehan'),
                        Forms\Components\TextInput::make('purchase_price')
                            ->label('Harga Beli')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0),
                        Forms\Components\Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('special_notes')
                            ->label('Catatan Khusus')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Foto & Video')
                    ->columns(2)
                    ->schema([
                        Forms\Components\FileUpload::make('photo_path')
                            ->label('Foto')
                            ->image()
                            ->directory('facilities/photos'),
                        Forms\Components\FileUpload::make('video_path')
                            ->label('Video')
                            ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm'])
                            ->directory('facilities/videos'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Barang')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('purchase_price')
                    ->label('Harga Beli')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('condition')
                    ->label('Kondisi')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::conditionOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'good' => 'success',
                        'minor_damage' => 'warning',
                        'broken' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('campus_id')
                    ->label('Kampus')
                    ->relationship('campus', 'name'),
                Tables\Filters\SelectFilter::make('facility_category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                Tables\Filters\SelectFilter::make('condition')
                    ->label('Kondisi')
                    ->options(self::conditionOptions()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListFacilities::route('/'),
            'create' => Pages\CreateFacility::route('/create'),
            'edit' => Pages\EditFacility::route('/{record}/edit'),
        ];
    }
}
