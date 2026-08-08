<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\RpkResource\Pages;
use App\Models\Rpk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RpkResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Rpk::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'RPK';

    protected static ?string $pluralModelLabel = 'RPK';

    protected static ?int $navigationSort = 5;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Identitas RPK')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('rombel_id')
                            ->label('Rombel / Kelas')
                            ->relationship('rombel', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('tutor_id')
                            ->label('Guru Penyusun')
                            ->relationship('tutor', 'name',
                                fn (Builder $query) => $query->whereIn('role', ['tutor', 'super_admin']))
                            ->searchable()
                            ->preload()
                            ->required()
                            // Di panel guru, penyusun terkunci ke akun yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\Select::make('semester')
                            ->label('Semester')
                            ->options([1 => 'Ganjil', 2 => 'Genap'])
                            ->default(1)
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('topic')
                            ->label('Pokok Bahasan')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('subtopic')
                            ->label('Sub Pokok Bahasan')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label('Alokasi Waktu (menit)')
                            ->numeric()
                            ->minValue(1)
                            ->suffix('menit'),
                    ]),
                Forms\Components\Section::make('Pembahasan')
                    ->description('Sesuai kolom cetak RPK Kuttab: Iman, Al-Qur\'an/Hadits, dan Ilmu.')
                    ->schema([
                        Forms\Components\Textarea::make('iman')
                            ->label('Iman')
                            ->rows(3),
                        Forms\Components\Textarea::make('quran_hadits')
                            ->label('Al-Qur\'an / Hadits')
                            ->helperText('Boleh sertakan teks Arab, terjemahan, dan nomor ayat/hadits.')
                            ->rows(4),
                        Forms\Components\Textarea::make('ilmu')
                            ->label('Ilmu')
                            ->rows(3),
                    ]),
                Forms\Components\Section::make('Kegiatan Pembelajaran')
                    ->columns(3)
                    ->schema([
                        Forms\Components\Textarea::make('activity_opening')
                            ->label('Kegiatan Awal')
                            ->rows(5),
                        Forms\Components\Textarea::make('activity_core')
                            ->label('Kegiatan Inti')
                            ->rows(5),
                        Forms\Components\Textarea::make('activity_closing')
                            ->label('Kegiatan Penutup')
                            ->rows(5),
                    ]),
                Forms\Components\Section::make('Berkas RPK')
                    ->description('Opsional: unggah dokumen asli (mis. hasil cetak Word) sebagai lampiran.')
                    ->schema([
                        Forms\Components\FileUpload::make('file_path')
                            ->label('Unggah Berkas')
                            ->directory('rpk')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->downloadable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('topic')
                    ->label('Pokok Bahasan')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Rpk $record): ?string => $record->subtopic)
                    ->wrap(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('rombel.name')
                    ->label('Rombel')
                    ->badge()
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\TextColumn::make('semester')
                    ->label('Semester')
                    ->formatStateUsing(fn ($state): string => $state == 1 ? 'Ganjil' : 'Genap')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label('Guru Penyusun')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label('Alokasi Waktu')
                    ->formatStateUsing(fn ($state): ?string => $state ? "{$state} menit" : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('subject_id')
                    ->label('Mata Pelajaran')
                    ->relationship('subject', 'name'),
                Tables\Filters\SelectFilter::make('rombel_id')
                    ->label('Rombel')
                    ->relationship('rombel', 'name'),
                Tables\Filters\SelectFilter::make('semester')
                    ->label('Semester')
                    ->options([1 => 'Ganjil', 2 => 'Genap']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        // RPK hanya discoped untuk panel guru (miliknya sendiri).
        if ($user && ! $user->isSuperAdmin() && self::isGuruPanel()) {
            return $query->where('tutor_id', $user->id);
        }

        return $query;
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
            'index' => Pages\ListRpks::route('/'),
            'create' => Pages\CreateRpk::route('/create'),
            'edit' => Pages\EditRpk::route('/{record}/edit'),
        ];
    }
}
