<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\ReportCardResource\Pages;
use App\Filament\Resources\ReportCardResource\RelationManagers\GradesRelationManager;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Services\AttendanceRecap;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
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
                Tables\Columns\TextColumn::make('rombel.name')
                    ->label('Rombel')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),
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
                Tables\Columns\TextColumn::make('reference_count')
                    ->label('Jml Nilai')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('reference_average')
                    ->label('Rata-rata')
                    ->badge()
                    ->placeholder('—')
                    ->color(fn ($state): string => $state === null ? 'gray' : ($state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger'))),
                Tables\Columns\TextColumn::make('rank')
                    ->label('Peringkat')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state): string => $state ? "ke-{$state}" : '—')
                    ->sortable(),
            ])
            ->groups([
                Tables\Grouping\Group::make('rombel.name')
                    ->label('Rombel')
                    ->getTitleFromRecordUsing(fn (ReportCard $record): string => $record->rombel?->name ?? 'Tanpa Rombel')
                    ->collapsible(),
            ])
            ->defaultGroup('rombel.name')
            ->filters([
                Tables\Filters\Filter::make('rombel_id')
                    ->label('Rombel')
                    ->form([
                        Forms\Components\Select::make('value')
                            ->label('Rombel')
                            ->options(fn (): array => self::rombelOptions())
                            ->default(fn (): ?int => self::defaultRombelId())
                            ->placeholder('Semua Rombel')
                            ->hintAction(
                                Forms\Components\Actions\Action::make('urutkanRombel')
                                    ->label('Urutkan')
                                    ->icon('heroicon-m-arrows-up-down')
                                    ->color('primary')
                                    ->modalHeading('Urutkan Daftar Rombel')
                                    ->modalDescription('Geser atau klik tombol panah atas/bawah untuk mengatur urutan rombel, lalu klik Simpan Urutan.')
                                    ->modalSubmitActionLabel('Simpan Urutan')
                                    ->modalWidth('md')
                                    ->fillForm(function (): array {
                                        $entries = self::rombelReorderEntries();

                                        return [
                                            'id_map' => json_encode(array_column($entries, 'id', 'label')),
                                            'rombels' => array_column($entries, 'label'),
                                        ];
                                    })
                                    ->form([
                                        Forms\Components\Hidden::make('id_map'),
                                        Forms\Components\Repeater::make('rombels')
                                            ->hiddenLabel()
                                            ->simple(
                                                Forms\Components\TextInput::make('label')
                                                    ->readOnly(),
                                            )
                                            ->addable(false)
                                            ->deletable(false)
                                            ->reorderable()
                                            ->reorderableWithButtons(),
                                    ])
                                    ->action(function (array $data): void {
                                        $idMap = json_decode((string) ($data['id_map'] ?? '{}'), true) ?: [];
                                        $labels = array_values($data['rombels'] ?? []);

                                        foreach ($labels as $index => $label) {
                                            $rombelId = $idMap[$label] ?? null;

                                            if ($rombelId) {
                                                Rombel::whereKey((int) $rombelId)
                                                    ->update(['sort_order' => $index + 1]);
                                            }
                                        }

                                        Notification::make()
                                            ->title('Urutan rombel berhasil disimpan.')
                                            ->success()
                                            ->send();
                                    }),
                            ),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $q): Builder => $q->where($q->qualifyColumn('rombel_id'), $data['value']),
                    ))
                    ->indicateUsing(function (array $data): ?string {
                        if (blank($data['value'] ?? null)) {
                            return null;
                        }

                        $name = self::rombelOptions()[(int) $data['value']] ?? null;

                        return $name ? "Rombel: {$name}" : null;
                    })
                    ->visible(fn (): bool => ! self::isOrtuPanel()),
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
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('gray')
                    ->url(fn (ReportCard $record): string => route('raport.pilih-tanggal', [
                        'card' => $record->id,
                        'target' => $record->type === 'mid' ? 'mid' : 'akademik',
                    ]))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('pdfDeskripsi')
                    ->label('Cetak Deskripsi')
                    ->icon('heroicon-o-document-text')
                    ->color('gray')
                    ->visible(fn (ReportCard $record): bool => $record->type !== 'mid')
                    ->url(fn (ReportCard $record): string => route('raport.pilih-tanggal', [
                        'card' => $record->id,
                        'target' => 'deskripsi',
                    ]))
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
                    Tables\Actions\BulkAction::make('pdfSemua')
                        ->label('Cetak Semua PDF')
                        ->icon('heroicon-o-printer')
                        ->color('gray')
                        ->visible(fn (): bool => ! self::isOrtuPanel())
                        ->url(function (?array $records): ?string {
                            return $records
                                ? route('raport.pilih-tanggal', ['ids' => implode(',', array_keys($records))])
                                : null;
                        })
                        ->openUrlInNewTab(),
                    Tables\Actions\BulkAction::make('rekapKehadiran')
                        ->label('Isi Ketidakhadiran dari Jurnal')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => self::isiRekapKehadiran($records)),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->paginated(fn ($livewire): bool => ! self::isOrtuPanel() && blank($livewire->tableFilters['rombel_id']['value'] ?? null))
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([10, 25, 50, 100])
            ->defaultSort('student.name', 'asc');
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
                        Infolists\Components\TextEntry::make('reference_average')
                            ->label('Rata-rata')
                            ->badge()
                            ->placeholder('—')
                            ->color(fn ($state): string => $state === null ? 'gray' : ($state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger'))),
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
                                    ->placeholder('—')
                                    ->color(fn ($state): string => $state === null ? 'gray' : ($state >= 85 ? 'success' : ($state >= 70 ? 'warning' : 'danger'))),
                                Infolists\Components\TextEntry::make('note')->label('Keterangan')->placeholder('—'),
                            ]),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return self::scopeReportQuery(
            parent::getEloquentQuery()
                ->with(['student', 'rombel'])
                ->withAvg('grades', 'score')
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

        $studentColumn = $query->qualifyColumn('student_id');

        if (self::isGuruPanel()) {
            return $query->whereIn($studentColumn, $user->taughtStudentIds());
        }

        if (self::isOrtuPanel()) {
            return $query->whereIn($studentColumn, $user->childrenIds());
        }

        return $query;
    }

    /**
     * Query rombel yang boleh dilihat user pada filter, terurut sesuai sort_order.
     */
    protected static function rombelQueryForFilter(): Builder
    {
        $user = auth()->user();
        $query = Rombel::query()->ordered();

        if (self::isGuruPanel() && $user && ! $user->isSuperAdmin()) {
            $query->whereIn('id', $user->handledRombelIds());
        }

        return $query;
    }

    /**
     * Daftar rombel untuk filter dropdown (langsung dimuat sebagai opsi statis tanpa async loading).
     *
     * @return array<int, string>
     */
    protected static function rombelOptions(): array
    {
        if (self::isOrtuPanel()) {
            return [];
        }

        return self::rombelQueryForFilter()->pluck('name', 'id')->all();
    }

    /**
     * Pasangan label unik dan ID rombel untuk modal pengurutan.
     *
     * @return array<int, array{id: int, label: string}>
     */
    protected static function rombelReorderEntries(): array
    {
        $rombels = self::rombelQueryForFilter()->get(['id', 'name', 'academic_year']);
        $nameCounts = $rombels->countBy('name');

        return $rombels->map(function (Rombel $rombel) use ($nameCounts): array {
            $label = ($nameCounts[$rombel->name] ?? 0) > 1
                ? "{$rombel->name} ({$rombel->academic_year})"
                : $rombel->name;

            return [
                'id' => $rombel->id,
                'label' => $label,
            ];
        })->all();
    }

    /**
     * Rombel bawaan pada filter agar satu rombel langsung tampil utuh di satu halaman.
     */
    protected static function defaultRombelId(): ?int
    {
        if (self::isOrtuPanel()) {
            return null;
        }

        return self::rombelQueryForFilter()
            ->whereHas('reportCards')
            ->value('id');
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
