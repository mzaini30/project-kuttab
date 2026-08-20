<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\QuranCurriculumResource\Pages;
use App\Models\QuranCurriculum;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kurikulum baku Tahsin & Tahfidz Kuttab — rujukan silabus per jenjang per
 * bulan, sumber dari berkas "Kurikulum_Tahsin_Tahfidz_Kuttab_OK.xlsx".
 */
class QuranCurriculumResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = QuranCurriculum::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Kurikulum Qur\'an';

    protected static ?string $pluralModelLabel = 'Kurikulum Tahsin & Tahfidz';

    protected static ?int $navigationSort = 9;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Silabus')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('grade')
                            ->label('Kelas')
                            ->options(QuranCurriculum::gradeOptions())
                            ->required()
                            ->native(false)
                            ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('grade_order', $state ? QuranCurriculum::gradeOrder($state) : null))
                            ->live(),
                        Forms\Components\Select::make('month')
                            ->label('Bulan')
                            ->options(QuranCurriculum::monthOptions())
                            ->required()
                            ->native(false)
                            ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('month_order', $state ? QuranCurriculum::monthOrder($state) : null))
                            ->live(),
                        Forms\Components\Hidden::make('grade_order')
                            ->default(fn (Forms\Get $get) => $get('grade') ? QuranCurriculum::gradeOrder($get('grade')) : null),
                        Forms\Components\Hidden::make('month_order')
                            ->default(fn (Forms\Get $get) => $get('month') ? QuranCurriculum::monthOrder($get('month')) : null),
                        Forms\Components\Textarea::make('tahsin')
                            ->label('Target Tahsin')
                            ->helperText('Kosongkan bila jenjang ini sudah tidak mengejar target tahsin.')
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('tahfidz')
                            ->label('Target Tahfidz')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('grade')
                    ->label('Kelas')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('month')
                    ->label('Bulan')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tahsin')
                    ->label('Target Tahsin')
                    ->placeholder('—')
                    ->wrap()
                    ->limit(80),
                Tables\Columns\TextColumn::make('tahfidz')
                    ->label('Target Tahfidz')
                    ->wrap()
                    ->limit(80),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('grade')
                    ->label('Kelas')
                    ->options(QuranCurriculum::gradeOptions()),
                Tables\Filters\SelectFilter::make('month')
                    ->label('Bulan')
                    ->options(QuranCurriculum::monthOptions()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->orderBy('grade_order')->orderBy('month_order');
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
            'index' => Pages\ListQuranCurriculums::route('/'),
            'create' => Pages\CreateQuranCurriculum::route('/create'),
            'edit' => Pages\EditQuranCurriculum::route('/{record}/edit'),
        ];
    }
}
