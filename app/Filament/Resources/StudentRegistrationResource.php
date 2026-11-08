<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasAccessControl;
use App\Filament\Resources\StudentRegistrationResource\Pages;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\StudentRegistration;
use Filament\Actions;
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

    /** @return array<string, string> prefix kolom => label */
    public static function parentRoles(): array
    {
        return ['father' => 'Ayah', 'mother' => 'Ibu', 'guardian' => 'Wali'];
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
                Forms\Components\Section::make('Identitas & Kondisi Anak')
                    ->columns(3)
                    ->schema([
                        Forms\Components\TextInput::make('child_order')->label('Anak ke')->numeric()->minValue(1),
                        Forms\Components\TextInput::make('height_cm')->label('Tinggi Badan (cm)')->numeric(),
                        Forms\Components\Select::make('blood_type')
                            ->label('Golongan Darah')
                            ->options(array_combine(config('ppdb.blood_types'), config('ppdb.blood_types')))
                            ->native(false),
                        Forms\Components\TextInput::make('birth_weight')->label('Berat Badan saat Lahir')->maxLength(32),
                        Forms\Components\TextInput::make('immunizations')->label('Imunisasi')->maxLength(255),
                        Forms\Components\TextInput::make('allergies')->label('Alergi / Pantangan Makan')->maxLength(255),
                        Forms\Components\Textarea::make('medical_history')->label('Penyakit Berat / Cacat Fisik')->columnSpanFull(),
                    ]),
                ...collect(self::parentRoles())->map(fn (string $label, string $who) => Forms\Components\Section::make("Data {$label}")
                    ->columns(3)
                    ->collapsible()
                    ->schema([
                        Forms\Components\TextInput::make("{$who}_name")->label("Nama {$label}")->maxLength(255),
                        Forms\Components\TextInput::make("{$who}_nik")->label('NIK')->maxLength(32),
                        Forms\Components\TextInput::make("{$who}_phone")->label('No. Telp / HP')->tel()->maxLength(32),
                        Forms\Components\TextInput::make("{$who}_birth_place")->label('Tempat Lahir')->maxLength(255),
                        Forms\Components\DatePicker::make("{$who}_birth_date")->label('Tanggal Lahir'),
                        Forms\Components\Select::make("{$who}_education")
                            ->label('Pendidikan Terakhir')
                            ->options(array_combine(config('ppdb.education_options'), config('ppdb.education_options')))
                            ->native(false),
                        Forms\Components\TextInput::make("{$who}_occupation")->label('Pekerjaan')->maxLength(255),
                        Forms\Components\Select::make("{$who}_income")
                            ->label('Penghasilan per Bulan')
                            ->options(config('ppdb.income_options'))
                            ->native(false),
                        Forms\Components\TextInput::make("{$who}_address")->label('Alamat')->maxLength(255),
                    ]))->values()->all(),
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
                Infolists\Components\Section::make('Identitas & Kondisi Anak')
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('child_order')->label('Anak ke')->placeholder('—'),
                        Infolists\Components\TextEntry::make('height_cm')->label('Tinggi Badan')->suffix(' cm')->placeholder('—'),
                        Infolists\Components\TextEntry::make('blood_type')->label('Golongan Darah')->placeholder('—'),
                        Infolists\Components\TextEntry::make('birth_weight')->label('Berat Badan saat Lahir')->placeholder('—'),
                        Infolists\Components\TextEntry::make('immunizations')->label('Imunisasi')->placeholder('—'),
                        Infolists\Components\TextEntry::make('allergies')->label('Alergi / Pantangan Makan')->placeholder('—'),
                        Infolists\Components\TextEntry::make('medical_history')->label('Penyakit Berat / Cacat Fisik')->placeholder('—')->columnSpanFull(),
                    ]),
                ...collect(self::parentRoles())->map(fn (string $label, string $who) => Infolists\Components\Section::make("Data {$label}")
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make("{$who}_name")->label("Nama {$label}")->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_nik")->label('NIK')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_phone")->label('No. Telp / HP')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_birth_place")->label('Tempat Lahir')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_birth_date")->label('Tanggal Lahir')->date('d M Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_education")->label('Pendidikan Terakhir')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_occupation")->label('Pekerjaan')->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_income")
                            ->label('Penghasilan per Bulan')
                            ->formatStateUsing(fn (?string $state): ?string => config('ppdb.income_options')[$state] ?? $state)
                            ->placeholder('—'),
                        Infolists\Components\TextEntry::make("{$who}_address")->label('Alamat')->placeholder('—'),
                    ]))->values()->all(),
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
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Santri')
                    ->placeholder('—')
                    ->url(fn (StudentRegistration $record): ?string => $record->student_id
                        ? StudentResource::getUrl('edit', ['record' => $record->student_id])
                        : null)
                    ->color('primary'),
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
                    ->modalHeading('Terima Pendaftar')
                    ->modalSubmitActionLabel('Terima & Masukkan ke Daftar Santri')
                    ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
                    ->form(self::approveFormSchema())
                    ->action(fn (StudentRegistration $record, array $data) => self::approve($record, $data)),
                Tables\Actions\Action::make('tolak')
                    ->label('Tolak')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
                    ->form(self::rejectFormSchema())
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

    /**
     * Isian saat pendaftar diterima — sekaligus data awal santrinya.
     *
     * @return array<int, Forms\Components\Component>
     */
    public static function approveFormSchema(): array
    {
        return [
            Forms\Components\Select::make('campus_id')
                ->label('Kampus / Rumah Belajar')
                ->options(fn (): array => Campus::orderBy('name')->pluck('name', 'id')->all())
                ->default(fn (StudentRegistration $record) => $record->campus_id)
                ->required()
                ->native(false)
                ->live(),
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
            // Sekalian menempatkan santri di rombelnya, supaya tidak perlu
            // dicari lagi lewat menu Rombel setelah diterima.
            Forms\Components\Select::make('rombel_id')
                ->label('Masukkan ke Rombel')
                ->helperText('Boleh dikosongkan — santri tetap masuk daftar dan bisa dimasukkan ke rombel kapan saja.')
                ->options(fn (Forms\Get $get): array => Rombel::query()
                    ->when($get('campus_id'), fn ($query, $campus) => $query->where('campus_id', $campus))
                    ->orderByDesc('academic_year')
                    ->orderBy('name')
                    ->pluck('name', 'id')
                    ->all())
                ->searchable()
                ->native(false),
        ];
    }

    /** @return array<int, Forms\Components\Component> */
    public static function rejectFormSchema(): array
    {
        return [
            Forms\Components\Textarea::make('review_note')
                ->label('Alasan Penolakan')
                ->required(),
        ];
    }

    /**
     * Tombol "Terima" untuk kepala halaman (Lihat/Ubah) — isian dan akibatnya
     * sama persis dengan tombol pada daftar.
     */
    public static function terimaHeaderAction(): Actions\Action
    {
        return Actions\Action::make('terima')
            ->label('Terima')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->modalHeading('Terima Pendaftar')
            ->modalSubmitActionLabel('Terima & Masukkan ke Daftar Santri')
            ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
            ->form(self::approveFormSchema())
            ->action(fn (StudentRegistration $record, array $data) => self::approve($record, $data));
    }

    public static function tolakHeaderAction(): Actions\Action
    {
        return Actions\Action::make('tolak')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (StudentRegistration $record): bool => $record->status === 'menunggu')
            ->form(self::rejectFormSchema())
            ->action(fn (StudentRegistration $record, array $data) => self::reject($record, $data));
    }

    /**
     * Menerima pendaftar: membuat santrinya di daftar siswa/santri, menyalin
     * data orang tua, lalu menutup pendaftaran dan kode aksesnya.
     *
     * @param  array<string, mixed>  $data
     */
    public static function approve(StudentRegistration $record, array $data): void
    {
        // Jaga-jaga bila tombol tertekan dua kali dari dua tab sekaligus —
        // satu pendaftar tidak boleh menjelma dua santri.
        if ($record->status === 'diterima' && $record->student_id) {
            Notification::make()
                ->title("{$record->name} sudah ada di daftar santri.")
                ->warning()
                ->send();

            return;
        }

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

            foreach (['father' => 'ayah', 'mother' => 'ibu', 'guardian' => 'wali'] as $who => $type) {
                if (filled($record->{"{$who}_name"})) {
                    $student->guardians()->create([
                        'type' => $type,
                        'name' => $record->{"{$who}_name"},
                        'nik' => $record->{"{$who}_nik"},
                        'phone' => $record->{"{$who}_phone"},
                        'occupation' => $record->{"{$who}_occupation"},
                        'income_range' => $record->{"{$who}_income"},
                    ]);
                }
            }

            if (filled($data['rombel_id'] ?? null) && ($rombel = Rombel::find($data['rombel_id']))) {
                $rombel->students()->syncWithoutDetaching([
                    $student->id => [
                        'roll_number' => ((int) $rombel->students()->max('rombel_student.roll_number')) + 1,
                    ],
                ]);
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

        $rombel = filled($data['rombel_id'] ?? null) ? Rombel::find($data['rombel_id']) : null;

        Notification::make()
            ->title("{$record->name} resmi terdaftar sebagai santri.")
            ->body($rombel
                ? "Sudah dimasukkan ke rombel {$rombel->name}."
                : 'Sekarang tampil di menu Data Santri.')
            ->success()
            ->send();
    }

    /** @param  array<string, mixed>  $data */
    public static function reject(StudentRegistration $record, array $data): void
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
