<?php

namespace Tests\Feature;

use App\Filament\Pages\DeskripsiNilai;
use App\Models\Campus;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\ScoreSheetPublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeskripsiNilaiTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private Campus $campus;

    private User $admin;

    private User $tutor;

    private User $otherTutor;

    private Subject $subject;

    private Rombel $rombel;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->admin = User::factory()->create(['role' => 'super_admin']);
        $this->tutor = User::factory()->create(['name' => 'Ustadzah Murni', 'role' => 'tutor']);
        $this->otherTutor = User::factory()->create(['name' => 'Ustadz Lain', 'role' => 'tutor']);

        $this->subject = Subject::create([
            'name' => 'Kisah',
            'category' => 'tsaqofah',
            'sort_order' => 1,
        ]);

        $this->rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'paralel' => 'Alif',
            'code' => '1A',
            'homeroom_teacher_id' => $this->tutor->id,
        ]);

        $this->student = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Abdurrahman Rafi',
            'nis' => '250001',
            'gender' => 'L',
            'grade_level' => 1,
            'kuttab' => 'Awwal',
            'status' => 'active',
        ]);

        $this->rombel->students()->attach($this->student->id, ['roll_number' => 1]);
    }

    public function test_halaman_deskripsi_nilai_dapat_diakses_di_panel_guru_dan_admin(): void
    {
        $this->actingAs($this->tutor)
            ->get('/guru/deskripsi-nilai')
            ->assertSuccessful()
            ->assertSee('Deskripsi Nilai')
            ->assertSee('Abdurrahman Rafi');

        $this->actingAs($this->admin)
            ->get('/admin/deskripsi-nilai')
            ->assertSuccessful()
            ->assertSee('Deskripsi Nilai');

        Subject::create(['name' => 'Adab', 'category' => 'muatan_khusus', 'sort_order' => 9]);
        Subject::create(['name' => 'Matematika', 'category' => 'murofaqot', 'sort_order' => 1]);
        $names = (new DeskripsiNilai)->subjectOptions()->values()->all();
        $sorted = $names;
        sort($sorted, SORT_STRING);
        $this->assertSame($sorted, $names);

        $parent = User::factory()->create(['role' => 'parent']);
        $this->actingAs($parent)
            ->get('/guru/deskripsi-nilai')
            ->assertForbidden();
    }

    public function test_simpan_deskripsi_membuat_rapot_dan_menjaga_nilai_angka(): void
    {
        $this->actingAs($this->tutor);

        // Simpan deskripsi saat nilai angka belum ada (score = null).
        Livewire::test(DeskripsiNilai::class)
            ->set('data.rombel_id', $this->rombel->id)
            ->set('data.semester', 1)
            ->set('data.subject_id', $this->subject->id)
            ->call('loadDeskripsi')
            ->set("deskripsi.{$this->student->id}", 'Ananda sangat antusias menyimak kisah para nabi.')
            ->call('simpan')
            ->assertHasNoErrors();

        $card = ReportCard::query()
            ->where('student_id', $this->student->id)
            ->where('type', 'semester')
            ->where('semester', 1)
            ->where('academic_year', self::YEAR)
            ->firstOrFail();

        $this->assertSame($this->rombel->id, $card->rombel_id);

        $grade = Grade::query()
            ->where('report_card_id', $card->id)
            ->where('subject_id', $this->subject->id)
            ->firstOrFail();

        $this->assertNull($grade->score);
        $this->assertSame('Ananda sangat antusias menyimak kisah para nabi.', $grade->note);

        // Setelah nilai angka terisi, mengubah deskripsi tidak mengubah nilai angka.
        $grade->update(['score' => 92]);

        Livewire::test(DeskripsiNilai::class)
            ->set('data.rombel_id', $this->rombel->id)
            ->set('data.semester', 1)
            ->set('data.subject_id', $this->subject->id)
            ->call('loadDeskripsi')
            ->set("deskripsi.{$this->student->id}", 'Ananda mampu menceritakan kembali kisah dengan baik.')
            ->call('simpan')
            ->assertHasNoErrors();

        $grade->refresh();
        $this->assertSame(92, $grade->score);
        $this->assertSame('Ananda mampu menceritakan kembali kisah dengan baik.', $grade->note);
    }

    public function test_guru_tidak_bisa_mengisi_rombel_guru_lain(): void
    {
        $this->actingAs($this->otherTutor);

        Livewire::test(DeskripsiNilai::class)
            ->set('data.rombel_id', $this->rombel->id)
            ->set('data.semester', 1)
            ->set('data.subject_id', $this->subject->id)
            ->set("deskripsi.{$this->student->id}", 'Percobaan tidak sah')
            ->call('simpan');

        $this->assertDatabaseCount('report_cards', 0);
        $this->assertDatabaseCount('grades', 0);
    }

    public function test_tarik_dari_olah_nilai_hanya_mengisi_baris_kosong(): void
    {
        $student2 = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Zaid Al-Farisi',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);
        $this->rombel->students()->attach($student2->id, ['roll_number' => 2]);

        $sheet = ScoreSheet::create([
            'rombel_id' => $this->rombel->id,
            'subject_id' => $this->subject->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
        $sheet->rows()->create([
            'student_id' => $this->student->id,
            'description' => 'Deskripsi dari Olah Nilai untuk Rafi.',
        ]);
        $sheet->rows()->create([
            'student_id' => $student2->id,
            'description' => 'Deskripsi dari Olah Nilai untuk Zaid.',
        ]);

        $this->actingAs($this->tutor);

        Livewire::test(DeskripsiNilai::class)
            ->set('data.rombel_id', $this->rombel->id)
            ->set('data.semester', 1)
            ->set('data.subject_id', $this->subject->id)
            ->call('loadDeskripsi')
            ->set("deskripsi.{$this->student->id}", 'Deskripsi manual yang sudah ada.')
            ->call('tarikDariOlahNilai')
            ->assertSet("deskripsi.{$this->student->id}", 'Deskripsi manual yang sudah ada.')
            ->assertSet("deskripsi.{$student2->id}", 'Deskripsi dari Olah Nilai untuk Zaid.');
    }

    public function test_publish_olah_nilai_tanpa_deskripsi_tidak_menghapus_deskripsi_tersimpan(): void
    {
        $card = ReportCard::create([
            'student_id' => $this->student->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
        $card->grades()->create([
            'subject_id' => $this->subject->id,
            'score' => null,
            'note' => 'Deskripsi penting dari modul Deskripsi Nilai.',
        ]);

        $sheet = ScoreSheet::create([
            'rombel_id' => $this->rombel->id,
            'subject_id' => $this->subject->id,
            'tutor_id' => $this->tutor->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
        $sheet->rows()->create([
            'student_id' => $this->student->id,
            'attitude_meetings' => [['d' => 30, 't' => 30, 'a' => 30]],
            'mid_score' => 90,
            'semester_score' => 90,
            'description' => null,
        ]);

        $this->actingAs($this->tutor);
        app(ScoreSheetPublisher::class)->publish($sheet->fresh());

        $grade = $card->grades()->where('subject_id', $this->subject->id)->firstOrFail();
        $this->assertNotNull($grade->score);
        $this->assertSame('Deskripsi penting dari modul Deskripsi Nilai.', $grade->note);
    }

    public function test_cetak_pdf_deskripsi_hasil_belajar_dan_otorisasi(): void
    {
        $card = ReportCard::create([
            'student_id' => $this->student->id,
            'rombel_id' => $this->rombel->id,
            'type' => 'semester',
            'semester' => 1,
            'academic_year' => self::YEAR,
            'homeroom_note' => 'Terus semangat murajaah di rumah.',
            'sick_days' => 1,
            'permit_days' => 2,
            'absent_days' => 0,
            'promotion_status' => 'naik',
            'next_kuttab' => 'Tsaani',
        ]);
        $card->grades()->create([
            'subject_id' => $this->subject->id,
            'score' => 94,
            'note' => 'Sangat baik dalam memahami dan meneladani kisah.',
        ]);

        // View mengikuti format resmi Deskripsi Hasil Belajar (Pelajari/Rapot Akademik).
        $html = view('raport.deskripsi', ['report' => $card->fresh(['student', 'grades.subject', 'rombel.homeroomTeacher', 'rombel.assistantTeacher'])])->render();
        $this->assertStringContainsString('DESKRIPSI HASIL BELAJAR SANTRI', $html);
        $this->assertStringContainsString('Abdurrahman Rafi', $html);
        $this->assertStringContainsString('Awwal Alif', $html);
        $this->assertStringContainsString('Sangat baik dalam memahami dan meneladani kisah.', $html);
        $this->assertStringContainsString('Ketidakhadiran / Absen', $html);
        $this->assertStringContainsString('Saran untuk diperhatikan:', $html);
        $this->assertStringContainsString('Terus semangat murajaah di rumah.', $html);
        $this->assertStringContainsString('Orangtua/ Wali Santri', $html);
        $this->assertStringContainsString('Kepala Kuttab Baitul Izzah', $html);
        $this->assertStringContainsString('NITP.', $html);
        $this->assertStringContainsString('Tsaani', $html);
        $this->assertStringNotContainsString('Predikat', $html);

        // Route PDF dapat diakses wali kelas & super admin, ditolak untuk guru lain.
        $this->actingAs($this->tutor)
            ->get(route('raport.deskripsi', $card))
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->admin)
            ->get(route('raport.deskripsi', $card))
            ->assertSuccessful();

        $this->actingAs($this->otherTutor)
            ->get(route('raport.deskripsi', $card))
            ->assertForbidden();
    }
}
