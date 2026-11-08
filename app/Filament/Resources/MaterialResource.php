<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\MaterialResource\Pages;
use App\Forms\Components\PrivateFileUpload;
use App\Models\Material;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Material::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Akademik';

    protected static ?string $modelLabel = 'Materi';

    protected static ?string $pluralModelLabel = 'Materi';

    protected static ?int $navigationSort = 2;

    /**
     * @return array<string, string>
     */
    public static function contentTypeOptions(): array
    {
        return [
            'file' => 'File / Dokumen',
            'video' => 'Video',
            'text' => 'Teks',
            'link' => 'Link',
        ];
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Detail Materi')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul Materi')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('subject_id')
                            ->label('Mata Pelajaran')
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('tutor_id')
                            ->label('Tutor')
                            // Hanya user dengan peran tutor yang bisa dipilih
                            ->relationship('tutor', 'name', fn (Builder $query) => $query->where('role', 'tutor'))
                            ->searchable()
                            ->preload()
                            ->required()
                            // Di panel guru, tutor terkunci ke akun yang login.
                            ->default(fn () => self::isGuruPanel() ? auth()->id() : null)
                            ->disabled(fn () => self::isGuruPanel())
                            ->dehydrated(),
                        Forms\Components\Select::make('content_type')
                            ->label('Jenis Konten')
                            ->options(self::contentTypeOptions())
                            ->default('file')
                            ->required()
                            ->live()
                            ->native(false),
                    ]),
                Forms\Components\Section::make('Konten')
                    ->schema([
                        // File upload muncul untuk jenis file/video
                        PrivateFileUpload::make('file_path')
                            ->label('Unggah File')
                            ->directory('materials')
                            ->acceptedFileTypes([
                                'application/pdf', 'text/plain', 'image/jpeg', 'image/png',
                                'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                'application/vnd.ms-powerpoint', 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                'video/mp4', 'video/webm', 'audio/mpeg',
                            ])
                            ->rules(['extensions:pdf,txt,jpg,jpeg,png,doc,docx,xls,xlsx,ppt,pptx,mp4,webm,mp3'])
                            ->maxSize(12288)
                            ->downloadable()
                            ->visible(fn (Forms\Get $get): bool => in_array($get('content_type'), ['file', 'video'], true)),
                        // Field teks/link muncul untuk jenis text/link/video (URL)
                        Forms\Components\Textarea::make('content')
                            ->label(fn (Forms\Get $get): string => $get('content_type') === 'link' || $get('content_type') === 'video' ? 'URL / Link' : 'Isi Materi')
                            ->rows(5)
                            ->columnSpanFull()
                            ->visible(fn (Forms\Get $get): bool => in_array($get('content_type'), ['text', 'link', 'video'], true)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->wrap(),
                Tables\Columns\TextColumn::make('subject.name')
                    ->label('Mata Pelajaran')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('tutor.name')
                    ->label('Tutor')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('content_type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::contentTypeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'file' => 'info',
                        'video' => 'danger',
                        'text' => 'warning',
                        'link' => 'success',
                        default => 'gray',
                    }),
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
                Tables\Filters\SelectFilter::make('content_type')
                    ->label('Jenis Konten')
                    ->options(self::contentTypeOptions()),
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

        // Materi hanya discoped untuk panel guru (miliknya sendiri).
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
            'index' => Pages\ListMaterials::route('/'),
            'create' => Pages\CreateMaterial::route('/create'),
            'edit' => Pages\EditMaterial::route('/{record}/edit'),
        ];
    }
}
