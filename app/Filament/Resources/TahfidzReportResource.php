<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\TahfidzReportResource\Pages;
use App\Filament\Resources\TahfidzReportResource\RelationManagers\DetailsRelationManager;
use App\Models\TahfidzDetail;
use App\Models\TahfidzReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TahfidzReportResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = TahfidzReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-bookmark-square';

    protected static ?string $navigationGroup = 'Rapot';

    protected static ?string $modelLabel = 'Rapot Tahfidz';

    protected static ?string $pluralModelLabel = 'Rapot Tahfidz';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Rapot Tahfidz')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('total_juz')
                            ->label('Total Capaian (Juz)')
                            ->numeric()
                            ->step(0.25)
                            ->suffix('Juz'),
                        Forms\Components\Select::make('semester')
                            ->label('Semester')
                            ->options([1 => 'Ganjil', 2 => 'Genap'])
                            ->default(1)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('academic_year')
                            ->label('Tahun Ajaran')
                            ->placeholder('2025/2026')
                            ->required()
                            ->maxLength(9),
                        Forms\Components\Textarea::make('note')
                            ->label('Catatan Pembimbing')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('total_juz')
                    ->label('Total Juz')
                    ->badge()
                    ->color('success')
                    ->suffix(' Juz'),
                Tables\Columns\TextColumn::make('semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => $state == 1 ? 'Ganjil' : 'Genap')
                    ->badge(),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                Tables\Columns\TextColumn::make('details_count')
                    ->label('Surah/Detail')
                    ->counts('details')
                    ->badge()
                    ->color('info'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap']),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('pdf')
                    ->label('Cetak Rapot')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (TahfidzReport $record): string => route('raport.tahfidz', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('juziyah')
                    ->label('Form Juziyah')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->url(fn (TahfidzReport $record): string => route('raport.juziyah', $record))
                    ->openUrlInNewTab(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('academic_year', 'desc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Rapot Tahfidz')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('student.name')->label('Santri'),
                        Infolists\Components\TextEntry::make('total_juz')->label('Total Capaian')->badge()->color('success')->suffix(' Juz'),
                        Infolists\Components\TextEntry::make('semester_label')->label('Semester')->badge(),
                        Infolists\Components\TextEntry::make('academic_year')->label('Tahun Ajaran'),
                        Infolists\Components\TextEntry::make('note')
                            ->label('Catatan Pembimbing')
                            ->placeholder('—')
                            ->columnSpan(2),
                    ]),
                Infolists\Components\Section::make('Rincian Hafalan')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('details')
                            ->label('')
                            ->columns(4)
                            ->schema([
                                Infolists\Components\TextEntry::make('surah')->label('Surah'),
                                Infolists\Components\TextEntry::make('juz')->label('Juz')->badge()->placeholder('—'),
                                Infolists\Components\TextEntry::make('from_ayah')
                                    ->label('Ayat')
                                    ->formatStateUsing(fn ($state, $record): string => trim(($record->from_ayah ?? '').' - '.($record->to_ayah ?? ''), ' -') ?: '—'),
                                Infolists\Components\TextEntry::make('predikat')->label('Predikat')->placeholder('—'),
                                Infolists\Components\TextEntry::make('murojaah_status')
                                    ->label('Murojaah')
                                    ->badge()
                                    ->formatStateUsing(fn ($state): string => TahfidzDetail::murojaahOptions()[$state] ?? '—')
                                    ->color(fn ($state): string => match ($state) {
                                        'lancar' => 'success',
                                        'cukup' => 'warning',
                                        'kurang' => 'danger',
                                        default => 'gray',
                                    }),
                            ]),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return ReportCardResource::scopeReportQuery(parent::getEloquentQuery());
    }

    public static function getRelations(): array
    {
        return [
            DetailsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTahfidzReports::route('/'),
            'create' => Pages\CreateTahfidzReport::route('/create'),
            'view' => Pages\ViewTahfidzReport::route('/{record}'),
            'edit' => Pages\EditTahfidzReport::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
