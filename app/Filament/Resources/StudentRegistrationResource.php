<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\StudentRegistrationResource\Pages;
use App\Models\Campus;
use App\Models\Student;
use App\Models\StudentRegistration;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class StudentRegistrationResource extends Resource
{
    use HasAccessControl;

    protected static ?string $model = StudentRegistration::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static ?string $navigationGroup = 'Penerimaan Santri Baru';

    protected static ?string $modelLabel = 'Pendaftar Baru';

    protected static ?string $pluralModelLabel = 'Pendaftar Baru';

    protected static ?int $navigationSort = 2;

    /** Data masuk lewat formulir publik — tidak dibuat manual di admin. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Calon Santri')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')->label('Nama Lengkap')->required()->maxLength(255),
                        Forms\Components\TextInput::make('nickname')->label('Nama Panggilan')->maxLength(255),
                        Forms\Components\Select::make('gender')
                            ->label('Jenis Kelamin')
                            ->options(['L' => 'Laki-laki', 'P' => 'Perempuan'])
                            ->required()
                            ->native(false),
                        Forms\Components\TextInput::make('nik')->label('NIK')->maxLength(32),
                        Forms\Components\TextInput::make('birth_place')->label('Tempat Lahir')->maxLength(255),
                        Forms\Components\DatePicker::make('birth_date')->label('Tanggal Lahir'),
                        Forms\Components\TextInput::make('address')->label('Alamat')->maxLength(255)->columnSpanFull(),
                        Forms\Components\TextInput::make('previous_school')->label('Asal Sekolah')->maxLength(255),
                        Forms\Components\TextInput::make('registration_class')->label('Mendaftar untuk Kelas')->maxLength(255),
                        Forms\Components\Select::make('campus_id')
                            ->label('Kampus / Rumah Belajar')
                            ->relationship('campus', 'name')
                            ->searchable()
                            ->preload(),
                    ]),
                Forms\Components\Section::make('Data Orang Tua / Wali')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('father_name')->label('Nama Ayah')->maxLength(255),
                        Forms\Components\TextInput::make('father_phone')->label('No. HP Ayah')->tel()->maxLength(32),
                        Forms\Components\TextInput::make('father_occupation')->label('Pekerjaan Ayah')->maxLength(255),
                        Forms\Components\TextInput::make('mother_name')->label('Nama Ibu')->maxLength(255),
                        Forms\Components\TextInput::make('mother_phone')->label('No. HP Ibu')->tel()->maxLength(32),
                        Forms\Components\TextInput::make('mother_occupation')->label('Pekerjaan Ibu')->maxLength(255),
                        Forms\Components\TextInput::make('guardian_name')->label('Nama Wali')->maxLength(255),
                        Forms\Components\TextInput::make('guardian_phone')->label('No. HP Wali')->tel()->maxLength(32),
                    ]),
                Forms\Components\Section::make('Catatan')
                    ->schema([
                        Forms\Components\Textarea::make('notes')->label('Catatan Pendaftar')->disabled()->columnSpanFull(),
                        Forms\Components\Textarea::make('review_note')->label('Catatan Admin')->columnSpanFull(),
                    ]),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Data Calon Santri')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('name')->label('Nama Lengkap'),
                        Infolists\Components\TextEntry::make('nickname')->label('Nama Panggilan')->placeholder('—'),
                        Infolists\Components\TextEntry::make('gender')
                            ->label('Jenis Kelamin')
                            ->formatStateUsing(fn (string $state): string => $state === 'L' ? 'Laki-laki' : 'Perempuan'),
                        Infolists\Components\TextEntry::make('nik')->label('NIK')->placeholder('—'),
                        Infolists\Components\TextEntry::make('birth_place')->label('Tempat Lahir')->placeholder('—'),
                        Infolists\Components\TextEntry::make('birth_date')->label('Tanggal Lahir')->date('d M Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make('address')->label('Alamat')->placeholder('—')->columnSpanFull(),
                        Infolists\Components\TextEntry::make('previous_school')->label('Asal Sekolah')->placeholder('—'),
                        Infolists\Components\TextEntry::make('registration_class')->label('Mendaftar untuk Kelas')->placeholder('—'),
                        Infolists\Components\TextEntry::make('campus.name')->label('Kampus / Rumah Belajar')->placeholder('—'),
                    ]),
                Infolists\Components\Section::make('Data Orang Tua / Wali')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('father_name')->label('Nama Ayah')->placeholder('—'),
                        Infolists\Components\TextEntry::make('father_phone')->label('No. HP Ayah')->placeholder('—'),
                        Infolists\Components\TextEntry::make('father_occupation')->label('Pekerjaan Ayah')->placeholder('—'),
                        Infolists\Components\TextEntry::make('mother_name')->label('Nama Ibu')->placeholder('—'),
                        Infolists\Components\TextEntry::make('mother_phone')->label('No. HP Ibu')->placeholder('—'),
                        Infolists\Components\TextEntry::make('mother_occupation')->label('Pekerjaan Ibu')->placeholder('—'),
                        Infolists\Components\TextEntry::make('guardian_name')->label('Nama Wali')->placeholder('—'),
                        Infolists\Components\TextEntry::make('guardian_phone')->label('No. HP Wali')->placeholder('—'),
                    ]),
                Infolists\Components\Section::make('Peninjauan')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn (string $state): string => StudentRegistration::statusOptions()[$state] ?? $state)
                            ->color(fn (string $state): string => match ($state) {
                                'diterima' => 'success',
                                'ditolak' => 'danger',
                                default => 'warning',
                            }),
                        Infolists\Components\TextEntry::make('reviewer.name')->label('Ditinjau Oleh')->placeholder('—'),
                        Infolists\Components\TextEntry::make('reviewed_at')->label('Ditinjau Pada')->dateTime('d M Y H:i')->placeholder('—'),
                        Infolists\Components\TextEntry::make('accessCode.code')->label('Kode Akses')->placeholder('—'),
                        Infolists\Components\TextEntry::make('notes')->label('Catatan Pendaftar')->placeholder('—')->columnSpanFull(),
                        Infolists\Components\TextEntry::make('review_note')->label('Catatan Admin')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (StudentRegistration $record): ?string => $record->registration_class)
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('campus.name')->label('Kampus')->placeholder('—')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('accessCode.code')->label('Kode Akses')->toggleable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => StudentRegistration::statusOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'diterima' => 'success',
                        'ditolak' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Mendaftar Pada')->dateTime('d M Y H:i')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(StudentRegistration::statusOptions()),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('terima')
                    ->label('Terima')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
                    ->form(self::approveFormSchema())
                    ->action(fn (StudentRegistration $record, array $data) => self::approve($record, $data)),
                Tables\Actions\Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
                    ->form([
                        Forms\Components\Textarea::make('review_note')
                            ->label('Alasan Penolakan')
                            ->required(),
                    ])
                    ->action(fn (StudentRegistration $record, array $data) => self::reject($record, $data)),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /** @return array<int, Forms\Components\Component> */
    protected static function approveFormSchema(): array
    {
        return [
            Forms\Components\Select::make('campus_id')
                ->label('Kampus / Rumah Belajar')
                ->options(fn (): array => Campus::pluck('name', 'id')->all())
                ->default(fn (StudentRegistration $record) => $record->campus_id)
                ->required(),
            Forms\Components\Select::make('grade_level')
                ->label('Kelas (SD)')
                ->options(StudentResource::gradeOptions())
                ->default(1)
                ->required()
                ->native(false),
            Forms\Components\TextInput::make('kuttab')
                ->label('Tingkat Kuttab')
                ->placeholder('mis. Awwal Alif'),
            Forms\Components\TextInput::make('nis')
                ->label('NIS')
                ->unique('students', 'nis'),
            Forms\Components\DatePicker::make('registered_at')
                ->label('Tanggal Diterima')
                ->default(now()),
        ];
    }

    /** @param  array<string, mixed>  $data */
    protected static function approve(StudentRegistration $record, array $data): void
    {
        DB::transaction(function () use ($record, $data) {
            $student = Student::create([
                'campus_id' => $data['campus_id'],
                'nis' => $data['nis'] ?? null,
                'nik' => $record->nik,
                'name' => $record->name,
                'nickname' => $record->nickname,
                'gender' => $record->gender,
                'birth_date' => $record->birth_date,
                'grade_level' => $data['grade_level'],
                'kuttab' => $data['kuttab'] ?? null,
                'address' => $record->address,
                'previous_school' => $record->previous_school,
                'registration_class' => $record->registration_class,
                'registered_at' => $data['registered_at'] ?? now(),
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);

            foreach ([
                ['type' => 'ayah', 'name' => $record->father_name, 'phone' => $record->father_phone, 'occupation' => $record->father_occupation],
                ['type' => 'ibu', 'name' => $record->mother_name, 'phone' => $record->mother_phone, 'occupation' => $record->mother_occupation],
                ['type' => 'wali', 'name' => $record->guardian_name, 'phone' => $record->guardian_phone, 'occupation' => null],
            ] as $guardian) {
                if (filled($guardian['name'])) {
                    $student->guardians()->create($guardian);
                }
            }

            $record->update([
                'status' => 'diterima',
                'student_id' => $student->id,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            if ($record->accessCode) {
                $record->accessCode->update([
                    'status' => 'terpakai',
                    'used_at' => $record->accessCode->used_at ?? now(),
                ]);
            }
        });

        Notification::make()
            ->title("{$record->name} resmi terdaftar sebagai santri.")
            ->success()
            ->send();
    }

    /** @param  array<string, mixed>  $data */
    protected static function reject(StudentRegistration $record, array $data): void
    {
        $record->update([
            'status' => 'ditolak',
            'review_note' => $data['review_note'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        // Kode dikembalikan aktif agar bisa dipakai lagi setelah pendaftar memperbaiki datanya.
        if ($record->accessCode && $record->accessCode->status === 'terpakai') {
            $record->accessCode->update(['status' => 'aktif']);
        }

        Notification::make()
            ->title("Pendaftaran {$record->name} ditolak.")
            ->warning()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudentRegistrations::route('/'),
            'view' => Pages\ViewStudentRegistration::route('/{record}'),
            'edit' => Pages\EditStudentRegistration::route('/{record}/edit'),
        ];
    }
}
