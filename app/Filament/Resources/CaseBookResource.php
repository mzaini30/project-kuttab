<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\CaseBookResource\Pages;
use App\Models\AdabCase;
use App\Models\CaseBook;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Buku Kasus — log kejadian per santri.
 *
 * Kejadian yang ternyata butuh pembinaan berkelanjutan bisa dinaikkan ke
 * Klinik Adab lewat tombol "Naikkan ke Klinik Adab", sehingga kronologinya
 * tidak perlu ditulis ulang di dua tempat.
 */
class CaseBookResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = CaseBook::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Catatan Kasus';

    protected static ?string $pluralModelLabel = 'Buku Kasus';

    protected static ?int $navigationSort = 9;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::query()->belumSelesai()->count();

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
                Forms\Components\Section::make('Kejadian')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\DatePicker::make('occurred_on')
                            ->label('Tanggal Kejadian')
                            ->default(now())
                            ->required(),
                        Forms\Components\TextInput::make('title')
                            ->label('Ringkasan')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('category')
                            ->label('Kategori')
                            ->options(CaseBook::categoryOptions())
                            ->default('lainnya')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options(CaseBook::statusOptions())
                            ->default('baru')
                            ->required()
                            ->native(false),
                        Forms\Components\Textarea::make('chronology')
                            ->label('Kronologi')
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Penanganan')
                    ->schema([
                        Forms\Components\Textarea::make('handling')
                            ->label('Tindakan Saat Itu')
                            ->rows(3),
                        Forms\Components\Textarea::make('follow_up')
                            ->label('Tindak Lanjut')
                            ->rows(3),
                        Forms\Components\Select::make('adab_case_id')
                            ->label('Berkas Klinik Adab')
                            ->relationship('adabCase', 'finding')
                            ->searchable()
                            ->preload()
                            ->placeholder('Belum dinaikkan')
                            ->helperText('Terisi otomatis bila kasus dinaikkan lewat tombol pada daftar.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'reporter']))
            ->columns([
                Tables\Columns\TextColumn::make('occurred_on')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Ringkasan')
                    ->searchable()
                    ->limit(50)
                    ->wrap(),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => CaseBook::categoryOptions()[$state] ?? (string) $state),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => CaseBook::statusOptions()[$state] ?? (string) $state)
                    ->color(fn (?string $state): string => match ($state) {
                        'selesai' => 'success',
                        'ditangani' => 'info',
                        default => 'warning',
                    }),
                Tables\Columns\IconColumn::make('adab_case_id')
                    ->label('Klinik Adab')
                    ->boolean()
                    ->trueIcon('heroicon-o-heart')
                    ->falseIcon('heroicon-o-minus-small')
                    ->trueColor('danger')
                    ->falseColor('gray')
                    ->tooltip(fn (CaseBook $record): string => $record->isEscalated()
                        ? 'Sudah dinaikkan ke Klinik Adab'
                        : 'Belum dinaikkan'),
                Tables\Columns\TextColumn::make('reporter.name')
                    ->label('Pelapor')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(CaseBook::statusOptions()),
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(CaseBook::categoryOptions()),
                Tables\Filters\SelectFilter::make('student_id')
                    ->label('Santri')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('escalate')
                    ->label('Naikkan ke Klinik Adab')
                    ->icon('heroicon-o-heart')
                    ->color('danger')
                    ->visible(fn (CaseBook $record): bool => ! $record->isEscalated() && ! self::isOrtuPanel())
                    ->form([
                        Forms\Components\Select::make('category')
                            ->label('Aspek Adab')
                            ->options(AdabCase::categoryOptions())
                            ->default('lainnya')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('coach_id')
                            ->label('Ustadz/Ustadzah Pembina')
                            ->options(fn (): array => User::query()
                                ->whereIn('role', ['tutor', 'super_admin'])
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable(),
                        Forms\Components\Textarea::make('plan')
                            ->label('Rencana Pembinaan')
                            ->rows(3),
                    ])
                    ->action(function (CaseBook $record, array $data): void {
                        // Kronologi kasus dipakai sebagai temuan awal pembinaan
                        // supaya tidak perlu diketik ulang.
                        $case = AdabCase::create([
                            'student_id' => $record->student_id,
                            'category' => $data['category'],
                            'finding' => $record->title."\n\n".$record->chronology,
                            'plan' => $data['plan'] ?? null,
                            'coach_id' => $data['coach_id'] ?? null,
                            'reported_by' => auth()->id(),
                            'status' => 'dalam_pembinaan',
                            'started_on' => now(),
                        ]);

                        $record->update([
                            'adab_case_id' => $case->id,
                            'status' => 'ditangani',
                        ]);

                        Notification::make()
                            ->title('Berkas pembinaan dibuka di Klinik Adab.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('occurred_on', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // Panel ortu: hanya catatan anaknya.
        if ($user && ! $user->isSuperAdmin() && self::isOrtuPanel()) {
            return $query->whereIn('student_id', $user->childrenIds());
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCaseBooks::route('/'),
            'create' => Pages\CreateCaseBook::route('/create'),
            'edit' => Pages\EditCaseBook::route('/{record}/edit'),
        ];
    }
}
