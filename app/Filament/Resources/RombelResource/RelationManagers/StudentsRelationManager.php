<?php

namespace App\Filament\Resources\RombelResource\RelationManagers;

use App\Filament\Resources\StudentResource;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    protected static ?string $title = 'Santri Rombel';

    protected static ?string $recordTitleAttribute = 'name';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('roll_number')
                ->label('No. Urut')
                ->numeric()
                ->minValue(1),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('roll_number')
                    ->label('No. Urut')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Santri')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('nis')
                    ->label('NIS')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('grade_level')
                    ->label('Kelas')
                    ->formatStateUsing(fn (?int $state): string => $state ? "Kelas {$state}" : '—')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('gender')
                    ->label('L/P')
                    ->formatStateUsing(fn (?string $state): string => $state === 'P' ? 'P' : 'L')
                    ->badge(),
            ])
            ->defaultSort('roll_number')
            ->headerActions([
                $this->tambahSantriAction(),
                $this->urutkanNamaAction(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('No. Urut'),
                Tables\Actions\DetachAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DetachBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Tambah banyak santri sekaligus: saring dulu menurut kelas/kampus, lalu
     * centang nama-namanya. Beda dari AttachAction bawaan yang hanya melayani
     * satu nama per bukaan modal.
     */
    protected function tambahSantriAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('tambahSantri')
            ->label('Tambah Santri')
            ->icon('heroicon-o-user-plus')
            ->modalHeading('Tambah Santri ke Rombel')
            ->modalSubmitActionLabel('Masukkan ke Rombel')
            ->modalWidth('3xl')
            ->form([
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\Select::make('grade_level')
                        ->label('Kelas (SD)')
                        ->options(StudentResource::gradeOptions())
                        ->placeholder('Semua kelas')
                        ->native(false)
                        ->live(),
                    Forms\Components\Select::make('campus_id')
                        ->label('Kampus / Rumah Belajar')
                        ->options(fn (): array => Campus::orderBy('name')->pluck('name', 'id')->all())
                        // Rombel milik satu kampus, jadi itu dugaan pertama
                        // yang paling masuk akal — masih bisa dilepas.
                        ->default(fn (): ?int => $this->getOwnerRecord()->campus_id)
                        ->placeholder('Semua kampus')
                        ->native(false)
                        ->live(),
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options(StudentResource::statusOptions())
                        ->default('active')
                        ->placeholder('Semua status')
                        ->native(false)
                        ->live(),
                ]),
                Forms\Components\CheckboxList::make('students')
                    ->label('Nama Santri')
                    ->helperText('Centang santri yang akan dimasukkan. Daftarnya urut menurut nama, dan yang sudah ada di rombel ini tidak ikut ditampilkan.')
                    ->options(fn (Forms\Get $get): array => $this->availableStudents([
                        'grade_level' => $get('grade_level'),
                        'campus_id' => $get('campus_id'),
                        'status' => $get('status'),
                    ])->all())
                    ->searchable()
                    ->bulkToggleable()
                    ->columns(2)
                    ->required()
                    ->live(),
            ])
            ->action(function (array $data): void {
                $rombel = $this->getOwnerRecord();

                $ids = array_filter(array_map('intval', $data['students'] ?? []));

                if ($ids === []) {
                    return;
                }

                // No. urut mengikuti abjad nama, menyambung nomor terakhir
                // yang sudah dipakai di rombel ini.
                $next = $this->nextRollNumber($rombel);

                $payload = Student::query()
                    ->whereIn('id', $ids)
                    ->orderBy('name')
                    ->pluck('id')
                    // Closure biasa, bukan arrow function: $next harus ikut
                    // bertambah di luar, bukan disalin per baris.
                    ->mapWithKeys(function (int $id) use (&$next): array {
                        return [$id => ['roll_number' => $next++]];
                    })
                    ->all();

                $rombel->students()->syncWithoutDetaching($payload);

                Notification::make()
                    ->title(count($payload).' santri masuk ke rombel '.$rombel->name.'.')
                    ->success()
                    ->send();
            });
    }

    /** Nomori ulang seluruh anggota rombel menurut abjad nama. */
    protected function urutkanNamaAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('urutkanNama')
            ->label('Urutkan No. Urut menurut Nama')
            ->icon('heroicon-o-bars-arrow-down')
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription('Seluruh No. Urut santri di rombel ini akan ditulis ulang 1, 2, 3, … menurut abjad nama.')
            ->action(function (): void {
                $rombel = $this->getOwnerRecord();

                $nomor = 1;

                foreach ($rombel->students()->reorder()->orderBy('students.name')->get() as $student) {
                    $rombel->students()->updateExistingPivot($student->id, ['roll_number' => $nomor++]);
                }

                Notification::make()
                    ->title('No. Urut disusun ulang menurut nama.')
                    ->success()
                    ->send();
            });
    }

    /**
     * Santri yang boleh dicentang: belum ada di rombel ini, lolos saringan
     * kelas/kampus/status, urut menurut nama.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, string> id => "Nama — NIS"
     */
    public function availableStudents(array $filters = []): Collection
    {
        $rombel = $this->getOwnerRecord();

        return Student::query()
            ->whereNotIn('id', $rombel->students()->reorder()->pluck('students.id'))
            ->when($filters['grade_level'] ?? null, fn ($query, $value) => $query->where('grade_level', $value))
            ->when($filters['campus_id'] ?? null, fn ($query, $value) => $query->where('campus_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->orderBy('name')
            ->get(['id', 'name', 'nis'])
            ->mapWithKeys(fn (Student $student): array => [
                $student->id => filled($student->nis)
                    ? "{$student->name} — {$student->nis}"
                    : $student->name,
            ]);
    }

    /** Nomor urut berikutnya yang belum terpakai di rombel ini. */
    protected function nextRollNumber(Rombel $rombel): int
    {
        return ((int) $rombel->students()->reorder()->max('rombel_student.roll_number')) + 1;
    }
}
