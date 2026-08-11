<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\PanelScoped;
use App\Filament\Resources\AnnouncementResource\Pages;
use App\Models\Announcement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    use PanelScoped;

    protected static ?string $model = Announcement::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Humas';

    protected static ?string $modelLabel = 'Pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Isi Pengumuman')
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\RichEditor::make('body')
                            ->label('Isi')
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make('Penayangan')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('Kategori')
                            ->options(Announcement::categoryOptions())
                            ->default('umum')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('audience')
                            ->label('Ditujukan Untuk')
                            ->options(Announcement::audienceOptions())
                            ->default('semua')
                            ->required()
                            ->native(false),
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload()
                            ->placeholder('Semua kampus')
                            ->helperText('Kosongkan bila berlaku untuk seluruh kampus.'),
                        Forms\Components\DateTimePicker::make('published_at')
                            ->label('Waktu Tayang')
                            ->seconds(false)
                            ->default(now())
                            ->helperText('Kosongkan untuk menyimpan sebagai draf.'),
                        Forms\Components\DatePicker::make('expires_at')
                            ->label('Berlaku Sampai')
                            ->helperText('Kosongkan bila tayang terus sampai dicabut manual.'),
                        Forms\Components\Toggle::make('is_pinned')
                            ->label('Sematkan di Atas')
                            ->inline(false),
                    ]),
                Forms\Components\Section::make('Lampiran')
                    ->schema([
                        Forms\Components\FileUpload::make('attachment_path')
                            ->label('Berkas Lampiran')
                            ->directory('pengumuman')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'image/jpeg',
                                'image/png',
                            ])
                            ->downloadable(),
                    ])
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_pinned')
                    ->label('')
                    ->boolean()
                    ->trueIcon('heroicon-s-bookmark')
                    ->falseIcon('')
                    ->trueColor('warning'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->wrap()
                    ->limit(80),
                Tables\Columns\TextColumn::make('category')
                    ->label('Kategori')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Announcement::categoryOptions()[$state] ?? (string) $state)
                    ->color('gray'),
                Tables\Columns\TextColumn::make('audience')
                    ->label('Sasaran')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Announcement::audienceOptions()[$state] ?? (string) $state)
                    ->color('info'),
                Tables\Columns\TextColumn::make('campus.name')
                    ->label('Kampus')
                    ->placeholder('Semua kampus')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Tayang')
                    ->dateTime('d M Y H:i')
                    ->placeholder('Draf')
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Sampai')
                    ->date('d M Y')
                    ->placeholder('—')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('Dibuat Oleh')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategori')
                    ->options(Announcement::categoryOptions()),
                Tables\Filters\SelectFilter::make('audience')
                    ->label('Sasaran')
                    ->options(Announcement::audienceOptions()),
                Tables\Filters\TernaryFilter::make('published')
                    ->label('Status Tayang')
                    ->placeholder('Semua')
                    ->trueLabel('Sedang tayang')
                    ->falseLabel('Draf / kedaluwarsa')
                    ->queries(
                        true: fn ($query) => $query->active(),
                        false: fn ($query) => $query->whereNot(fn ($q) => $q->active()),
                    ),
            ])
            ->actions([
                Tables\Actions\Action::make('publish')
                    ->label('Tayangkan')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->visible(fn (Announcement $record): bool => ! $record->isPublished())
                    ->requiresConfirmation()
                    ->action(fn (Announcement $record) => $record->update(['published_at' => now()])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('published_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
