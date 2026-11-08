<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\StudentPermitResource\Pages;
use App\Forms\Components\PrivateFileUpload;
use App\Models\StudentPermit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Perizinan Santri — surat izin sakit/keperluan beserta persetujuannya.
 *
 * Izin yang disetujui ikut mengisi Daftar Hadir pada tanggal yang belum
 * dicatat guru, sehingga santri berizin tidak terhitung alpha di rapot.
 */
class StudentPermitResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = StudentPermit::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope-open';

    protected static ?string $navigationGroup = 'Kesiswaan';

    protected static ?string $modelLabel = 'Perizinan Santri';

    protected static ?string $pluralModelLabel = 'Perizinan Santri';

    protected static ?int $navigationSort = 2;

    /**
     * Jumlah pengajuan yang masih menunggu keputusan.
     */
    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', 'diajukan')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pengajuan Izin')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('type')
                            ->label('Jenis Izin')
                            ->options(StudentPermit::typeOptions())
                            ->default('izin')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(StudentPermit::statusOptions())
                            ->default('diajukan')
                            ->required()
                            ->native(false),
                        Forms\Components\DatePicker::make('start_date')
                            ->label('Mulai Tanggal')
                            ->default(now())
                            ->required()
                            ->live(),
                        Forms\Components\DatePicker::make('end_date')
                            ->label('Sampai Tanggal')
                            ->default(now())
                            ->required()
                            ->afterOrEqual('start_date')
                            ->helperText('Isi sama dengan tanggal mulai bila izin hanya sehari.'),
                        Forms\Components\Textarea::make('reason')
                            ->label('Alasan')
                            ->rows(3)
                            ->required()
                            ->columnSpanFull(),
                        PrivateFileUpload::make('attachment_path')
                            ->rules(['extensions:pdf,jpg,jpeg,png'])
                            ->maxSize(5120)
                            ->label('Surat Keterangan')
                            ->helperText('Surat dokter atau surat dari orang tua/wali.')
                            ->directory('perizinan')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->downloadable()
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Keputusan')
                    ->description('Terisi otomatis saat memakai tombol Setujui / Tolak pada daftar.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Textarea::make('decision_note')
                            ->label('Catatan Keputusan')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('approved_by')
                            ->label('Diputuskan Oleh')
                            ->relationship('approver', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\DateTimePicker::make('approved_at')
                            ->label('Waktu Keputusan')
                            ->seconds(false),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'approver']))
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => StudentPermit::typeOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => $state === 'sakit' ? 'info' : 'gray'),
                Tables\Columns\TextColumn::make('start_date')
                    ->label('Rentang Izin')
                    ->state(fn (StudentPermit $record): string => $record->start_date->translatedFormat('d M Y')
                        .($record->end_date->ne($record->start_date)
                            ? ' – '.$record->end_date->translatedFormat('d M Y')
                            : ''))
                    ->description(fn (StudentPermit $record): string => $record->duration_label)
                    ->sortable(),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(40)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => StudentPermit::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'disetujui' => 'success',
                        'ditolak' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('approver.name')
                    ->label('Diputuskan Oleh')
                    ->placeholder('—')
                    ->description(fn (StudentPermit $record): ?string => $record->approved_at?->translatedFormat('d M Y H:i'))
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(StudentPermit::statusOptions()),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(StudentPermit::typeOptions()),
                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Santri')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Setujui')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (StudentPermit $record): bool => $record->status !== 'disetujui' && ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->modalDescription('Izin yang disetujui akan mengisi Daftar Hadir pada tanggal yang belum dicatat guru.')
                    ->form([
                        Forms\Components\Textarea::make('decision_note')
                            ->label('Catatan (opsional)')
                            ->rows(2),
                    ])
                    ->action(function (StudentPermit $record, array $data): void {
                        $record->update([
                            'status' => 'disetujui',
                            'decision_note' => $data['decision_note'] ?? null,
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);

                        Notification::make()
                            ->title('Izin disetujui.')
                            ->body("Berlaku {$record->duration_label} untuk {$record->student?->name}.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (StudentPermit $record): bool => $record->status === 'diajukan' && ! self::isOrtuPanel())
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('decision_note')
                            ->label('Alasan Penolakan')
                            ->rows(2)
                            ->required(),
                    ])
                    ->action(function (StudentPermit $record, array $data): void {
                        $record->update([
                            'status' => 'ditolak',
                            'decision_note' => $data['decision_note'],
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approveBulk')
                        ->label('Setujui Terpilih')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->visible(fn (): bool => ! self::isOrtuPanel())
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records
                            ->where('status', '!=', 'disetujui')
                            ->each(fn (StudentPermit $record) => $record->update([
                                'status' => 'disetujui',
                                'approved_by' => auth()->id(),
                                'approved_at' => now(),
                            ]))),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('start_date', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Orang tua hanya melihat izin anaknya.
        if ($user && ! $user->isSuperAdmin() && self::isOrtuPanel()) {
            return $query->whereIn('student_id', $user->childrenIds());
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudentPermits::route('/'),
            'create' => Pages\CreateStudentPermit::route('/create'),
            'edit' => Pages\EditStudentPermit::route('/{record}/edit'),
        ];
    }
}
