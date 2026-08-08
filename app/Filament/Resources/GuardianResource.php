<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\GuardianResource\Pages;
use App\Models\Guardian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GuardianResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = Guardian::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Kesiswaan';

    protected static ?string $modelLabel = 'Orang Tua / Wali';

    protected static ?string $pluralModelLabel = 'Orang Tua / Wali';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Orang Tua / Wali')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Santri')
                            ->relationship('student', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Forms\Components\Select::make('type')
                            ->label('Status')
                            ->options(Guardian::typeOptions())
                            ->default('ayah')
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nik')
                            ->label('NIK')
                            ->maxLength(32),
                        Forms\Components\TextInput::make('phone')
                            ->label('No. HP')
                            ->tel()
                            ->maxLength(32),
                        Forms\Components\TextInput::make('occupation')
                            ->label('Pekerjaan')
                            ->maxLength(255),
                        Forms\Components\Select::make('income_range')
                            ->label('Penghasilan')
                            ->options([
                                '< 3.000.000' => '< Rp 3.000.000',
                                '3.000.000 - 5.000.000' => 'Rp 3.000.000 - 5.000.000',
                                '5.000.000 - 10.000.000' => 'Rp 5.000.000 - 10.000.000',
                                '> 10.000.000' => '> Rp 10.000.000',
                            ])
                            ->native(false),
                        Forms\Components\Select::make('user_id')
                            ->label('Akun Login (opsional)')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->helperText('Tautkan bila orang tua memiliki akun login.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('type')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Guardian::typeOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'ayah' => 'info',
                        'ibu' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('No. HP')
                    ->searchable(),
                Tables\Columns\TextColumn::make('occupation')
                    ->label('Pekerjaan')
                    ->searchable()
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('Status')
                    ->options(Guardian::typeOptions()),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuardians::route('/'),
            'create' => Pages\CreateGuardian::route('/create'),
            'edit' => Pages\EditGuardian::route('/{record}/edit'),
        ];
    }
}
