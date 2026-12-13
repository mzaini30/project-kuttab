<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\TahsinReportResource\Pages;
use App\Filament\Resources\TahsinReportResource\RelationManagers\AssessmentsRelationManager;
use App\Models\TahsinReport;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TahsinReportResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = TahsinReport::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Rapot';

    protected static ?string $modelLabel = 'Rapot Tahsin';

    protected static ?string $pluralModelLabel = 'Rapot Al-Qur\'an Tahsin';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Rapot Tahsin')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\TextInput::make('level')
                            ->label('Jilid / Tingkat')
                            ->maxLength(255),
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
                Tables\Columns\TextColumn::make('level')
                    ->label('Jilid')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => $state == 1 ? 'Ganjil' : 'Genap')
                    ->badge(),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                Tables\Columns\TextColumn::make('assessments_count')
                    ->label('Aspek Dinilai')
                    ->counts('assessments')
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
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (TahsinReport $record): string => route('raport.tahsin', $record))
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
                Infolists\Components\Section::make('Rapot Al-Qur\'an Tahsin')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('student.name')->label('Santri'),
                        Infolists\Components\TextEntry::make('level')->label('Jilid / Tingkat')->badge()->placeholder('—'),
                        Infolists\Components\TextEntry::make('semester_label')->label('Semester')->badge(),
                        Infolists\Components\TextEntry::make('academic_year')->label('Tahun Ajaran'),
                        Infolists\Components\TextEntry::make('note')
                            ->label('Catatan Pembimbing')
                            ->placeholder('—')
                            ->columnSpan(2),
                    ]),
                Infolists\Components\Section::make('Rincian Penilaian Aspek')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('assessments')
                            ->label('')
                            ->columns(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('aspect')->label('Aspek'),
                                Infolists\Components\TextEntry::make('score')
                                    ->label('Nilai')
                                    ->badge()
                                    ->color(fn ($state): string => $state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger')),
                                Infolists\Components\TextEntry::make('predikat')->label('Predikat')->placeholder('—'),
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
            AssessmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTahsinReports::route('/'),
            'create' => Pages\CreateTahsinReport::route('/create'),
            'view' => Pages\ViewTahsinReport::route('/{record}'),
            'edit' => Pages\EditTahsinReport::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
