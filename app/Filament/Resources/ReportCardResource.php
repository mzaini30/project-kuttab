<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\ReportCardResource\Pages;
use App\Filament\Resources\ReportCardResource\RelationManagers\GradesRelationManager;
use App\Models\ReportCard;
use App\Services\AttendanceRecap;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReportCardResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = ReportCard::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Rapot';

    protected static ?string $modelLabel = 'Rapot Akademik';

    protected static ?string $pluralModelLabel = 'Rapot Akademik';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Rapot')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Siswa')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('type')
                            ->label('Jenis Rapot')
                            ->options(ReportCard::TYPES)
                            ->default('semester')
                            ->required()
                            ->native(false),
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
                            ->maxLength(20),
                        Forms\Components\Textarea::make('homeroom_note')
                            ->label('Catatan Wali Kelas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Placeholder::make('grades_hint')
                    ->label('')
                    ->content('Simpan rapot terlebih dahulu, lalu tambahkan nilai per mata pelajaran di bawah (tab Nilai).')
                    ->visibleOn('create'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Siswa')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (ReportCard $record): string => $record->type_label)
                    ->badge()
                    ->color(fn (ReportCard $record): string => $record->type === 'mid' ? 'warning' : 'success'),
                Tables\Columns\TextColumn::make('semester')
                    ->label('Semester')
                    ->formatStateUsing(fn (ReportCard $record): string => $record->semester_label)
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('academic_year')
                    ->label('Tahun Ajaran')
                    ->sortable(),
                Tables\Columns\TextColumn::make('grades_count')
                    ->label('Jml Nilai')
                    ->counts('grades')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('average_score')
                    ->label('Rata-rata')
                    ->badge()
                    ->color(fn ($state): string => $state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger')),
                Tables\Columns\TextColumn::make('rank')
                    ->label('Peringkat')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => $state ? "ke-{$state}" : '—')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis Rapot')
                    ->options(ReportCard::TYPES),
                Tables\Filters\SelectFilter::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap']),
                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Siswa')
                    ->relationship('student', 'name')
                    ->searchable(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (ReportCard $record): string => $record->type === 'mid'
                        ? route('raport.mid', $record)
                        : route('raport.akademik', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('rekapKehadiran')
                    ->label('Isi Ketidakhadiran dari Jurnal')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('gray')
                    ->visible(fn (): bool => ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->modalDescription('Jumlah hari sakit, izin, dan tanpa keterangan dihitung ulang dari presensi jurnal sepanjang semester ini. Isian lama akan ditimpa.')
                    ->action(fn (ReportCard $record) => self::isiRekapKehadiran([$record])),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('rekapKehadiran')
                        ->label('Isi Ketidakhadiran dari Jurnal')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::isiRekapKehadiran($records)),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Hitung ulang rekap ketidakhadiran dari presensi jurnal.
     *
     * Rapot tanpa rombel dilewati — tanpa rombel, tidak ada daftar hadir yang
     * bisa dirujuk.
     *
     * @param  iterable<int, ReportCard>  $records
     */
    protected static function isiRekapKehadiran(iterable $records): void
    {
        $filled = app(AttendanceRecap::class)->fillReportCards($records);

        Notification::make()
            ->title($filled > 0
                ? "Ketidakhadiran {$filled} rapot diperbarui dari jurnal."
                : 'Tidak ada rapot yang bisa diisi — pastikan rapot tertaut ke rombel dan jurnalnya sudah dipresensi.')
            ->color($filled > 0 ? 'success' : 'warning')
            ->send();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Rapot Akademik')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('student.name')->label('Santri'),
                        Infolists\Components\TextEntry::make('semester_label')->label('Semester')->badge(),
                        Infolists\Components\TextEntry::make('academic_year')->label('Tahun Ajaran'),
                        Infolists\Components\TextEntry::make('average_score')
                            ->label('Rata-rata')
                            ->badge()
                            ->color(fn ($state): string => $state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger')),
                        Infolists\Components\TextEntry::make('homeroom_note')
                            ->label('Catatan Wali Kelas')
                            ->placeholder('—')
                            ->columnSpan(2),
                    ]),
                Infolists\Components\Section::make('Rincian Nilai')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('grades')
                            ->label('')
                            ->columns(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('subject.name')->label('Mata Pelajaran'),
                                Infolists\Components\TextEntry::make('score')
                                    ->label('Nilai')
                                    ->badge()
                                    ->color(fn ($state): string => $state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger')),
                                Infolists\Components\TextEntry::make('note')->label('Keterangan')->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return self::scopeReportQuery(
            parent::getEloquentQuery()->withAvg('grades', 'score')
        );
    }

    /**
     * Scoping bersama untuk rapot: guru = siswa yang diampu, ortu = anaknya.
     */
    public static function scopeReportQuery(Builder $query): Builder
    {
        $user = auth()->user();

        if (! $user || $user->isSuperAdmin()) {
            return $query;
        }

        if (self::isGuruPanel()) {
            return $query->whereIn('student_id', $user->taughtStudentIds());
        }

        if (self::isOrtuPanel()) {
            return $query->whereIn('student_id', $user->childrenIds());
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            GradesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReportCards::route('/'),
            'create' => Pages\CreateReportCard::route('/create'),
            'view' => Pages\ViewReportCard::route('/{record}'),
            'edit' => Pages\EditReportCard::route('/{record}/edit'),
        ];
    }
}
