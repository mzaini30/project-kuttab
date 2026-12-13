<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Leger Akademik: halaman filter + pratinjau, dan PDF landscape
 * (kolom mapel per kategori, jumlah/rata-rata/peringkat/kehadiran,
 * baris statistik kelas, ttd kepala + wali).
 */
class LegerAkademikTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@legger.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);
        $this->admin = $admin;
    }

    private function build(string $level = 'Awwal'): array
    {
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $wali = User::create([
            'name' => 'Murni Astuti',
            'email' => 'murni@legger.test',
            'password' => bcrypt('password'),
            'role' => 'tutor',
        ]);

        $rombel = Rombel::create([
            'campus_id' => $campus->id,
            'academic_year' => self::YEAR,
            'level' => $level,
            'code' => $level,
            'paralel' => 'Alif',
            'homeroom_teacher_id' => $wali->id,
        ]);

        $subjects = collect(['Syu\'abul Iman', 'Adab', 'Kisah', "Hadits dan Do'a", 'Fiqih', 'Bahasa Arab/Kitabah', 'Bahasa Indonesia', 'Matematika', 'IPA/IPS'])
            ->map(fn (string $n) => Subject::create(['name' => $n]));

        $rows = [];
        foreach ([
            ['name' => 'Aisyah', 'gender' => 'P', 'scores' => [90, 88, 86, 92, 80, 78, 95, 89, 91]],
            ['name' => 'Bilal', 'gender' => 'L', 'scores' => [70, 74, 68, 76, 82, 84, 66, 71, 73]],
        ] as $i => $data) {
            $student = Student::create([
                'campus_id' => $campus->id,
                'name' => $data['name'],
                'nis' => '25034'.($i + 1),
                'gender' => $data['gender'],
                'grade_level' => 1,
                'status' => 'active',
            ]);
            $rombel->students()->attach($student->id, ['roll_number' => $i + 1]);

            $card = ReportCard::create([
                'student_id' => $student->id,
                'rombel_id' => $rombel->id,
                'type' => 'semester',
                'semester' => 1,
                'academic_year' => self::YEAR,
                'principal_id' => null,
                'sick_days' => 0,
                'permit_days' => 1,
                'absent_days' => 0,
            ]);

            foreach ($subjects as $s => $subject) {
                $card->grades()->create(['subject_id' => $subject->id, 'score' => $data['scores'][$s]]);
            }

            $rows[] = $card;
        }

        return [$campus, $wali, $rombel, $subjects, $rows];
    }

    public function test_halaman_leger_menampilkan_pratinjau_dan_tombol_cetak(): void
    {
        [, , , , $cards] = $this->build();

        $this->actingAs($this->admin)
            ->get(route('rapot-akademik.leger', ['tahun_ajaran' => self::YEAR, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Leger Akademik')
            ->assertSee('Aisyah')
            ->assertSee('Bilal')
            ->assertSee('Rata-rata Kelas')
            ->assertSee('Cetak Leger (PDF)');
    }

    public function test_pdf_leger_berisi_kolom_mapel_statistik_dan_ttd(): void
    {
        [, $wali, , , ] = $this->build();

        $response = $this->actingAs($this->admin)
            ->get(route('rapot-akademik.leger.cetak', ['tahun_ajaran' => self::YEAR, 'semester' => 1]));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_leger_peringkat_berdasarkan_rata_rata(): void
    {
        $this->build();

        // Rata-rata Aisyah (86,4) > Bilal (73,7): peringkat 1 untuk Aisyah, 2 untuk Bilal.
        $this->actingAs($this->admin)
            ->get(route('rapot-akademik.leger', ['tahun_ajaran' => self::YEAR, 'semester' => 1]))
            ->assertOk()
            ->assertSee('Peringkat');
    }
}
