<?php

namespace Tests\Feature;

use App\Filament\Pages\NilaiMidQuran;
use App\Models\Campus;
use App\Models\ReportCard;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Rapot MID Semester: susunan Murofaqot per kelas, identitas dari rombel,
 * penandatangan per kelas, dan isian Qur'an dari menu Nilai MID Tahsin Tahfidz.
 */
class RapotMidTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2025/2026';

    private Campus $campus;

    private User $wali;

    private User $pendamping;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->wali = $this->makeUser('Murni Astuti', 'murni', '201707 2 020');
        $this->pendamping = $this->makeUser('Zulfa Ilmiah', 'zulfa', '202210 2 032');
    }

    private function makeUser(string $name, string $slug, string $nip): User
    {
        $user = User::create([
            'name' => $name,
            'email' => "{$slug}@homeschooling.test",
            'password' => bcrypt('password'),
            'role' => 'tutor',
        ]);
        $user->forceFill(['nip' => $nip])->save();

        return $user;
    }

    /** Rapot MID santri pada rombel level tertentu (rapot belum tertaut rombel). */
    private function makeCard(string $level): ReportCard
    {
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => $level,
            'code' => $level,
            'homeroom_teacher_id' => $this->wali->id,
            'assistant_teacher_id' => $this->pendamping->id,
        ]);

        $student = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Ziyad Hazimulfikri',
            'nis' => '250342'.$level,
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);
        $rombel->students()->attach($student->id);

        return ReportCard::create([
            'student_id' => $student->id,
            'type' => 'mid',
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);
    }

    private function render(ReportCard $card): string
    {
        return view('raport.mid', ['report' => $card->fresh(), 'tahsin' => null, 'tahfidz' => null])->render();
    }

    public function test_tamhidi_memakai_murofaqot_calis_berhitung_kreatifitas(): void
    {
        $rows = $this->makeCard('Tamhidi')->midRows();

        $this->assertSame(['Calis', 'Berhitung', 'Kreatifitas'], array_column($rows['Murofaqot'], 'label'));
    }

    public function test_kelas_satu_sampai_enam_memakai_murofaqot_bindo_mtk_ipa_ips(): void
    {
        $card = $this->makeCard('Tsaalits');
        $card->grades()->create(['subject_id' => Subject::create(['name' => 'IPA/IPS'])->id, 'score' => 88]);

        $rows = $card->midRows();

        $this->assertSame(['Bahasa Indonesia', 'Matematika', 'IPA/IPS'], array_column($rows['Murofaqot'], 'label'));
        $this->assertSame(88, $rows['Murofaqot'][2]['grade']->score);
    }

    public function test_nis_dan_kuttab_diambil_dari_rombel(): void
    {
        $html = $this->render($this->makeCard('Tamhidi'));

        $this->assertStringContainsString('250342', $html);
        $this->assertStringContainsString('Tamhidi', $html);
    }

    public function test_satu_wali_kelas_sesuai_rombel(): void
    {
        foreach (['Awwal', 'Tsaani'] as $level) {
            $html = $this->render($this->makeCard($level));

            $this->assertStringNotContainsString('Wali Kelas 1', $html);
            $this->assertStringNotContainsString('Wali Kelas 2', $html);
            $this->assertStringContainsString('Wali Kelas', $html);
            $this->assertStringContainsString('Murni Astuti', $html);
        }

        $html = $this->render($this->makeCard('Tamhidi'));
        $this->assertStringContainsString('Wali Kelas 1', $html);
        $this->assertStringContainsString('Wali Kelas 2', $html);
        $this->assertStringContainsString('Murni Astuti', $html);
    }

    public function test_menu_nilai_mid_quran_menyimpan_dan_tercetak(): void
    {
        $card = $this->makeCard('Tamhidi');
        $rombel = Rombel::first();
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@homeschooling.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin);

        Livewire::test(NilaiMidQuran::class)
            ->set('data.rombel_id', $rombel->id)
            ->set('data.semester', 1)
            ->call('loadNilai')
            ->set("nilai.{$card->student_id}", [
                'tahsin_kuantitatif' => 'UMMI Jilid 1 Hal 20',
                'tahsin_kualitatif' => 'Tercapai',
                'tahfidz_kuantitatif' => "Al Qori'ah",
                'tahfidz_kualitatif' => 'Terlampaui',
            ])
            ->call('simpan')
            ->assertHasNoErrors();

        $card->refresh();
        $this->assertSame('UMMI Jilid 1 Hal 20', $card->tahsin_kuantitatif);
        $this->assertSame('Terlampaui', $card->tahfidz_kualitatif);
        $this->assertSame($rombel->id, $card->rombel_id);

        // Nilai Qur'an tidak lagi tercetak di rapot angka; rapotnya ada di
        // leger/rapot Qur'an.
        $html = $this->render($card);
        $this->assertStringNotContainsString('UMMI Jilid 1 Hal 20', $html);
    }

    public function test_kualitatif_di_luar_pilihan_ditolak(): void
    {
        $card = $this->makeCard('Tamhidi');
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@homeschooling.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin);

        Livewire::test(NilaiMidQuran::class)
            ->set('data.rombel_id', Rombel::first()->id)
            ->set("nilai.{$card->student_id}.tahsin_kualitatif", 'Baik')
            ->call('simpan')
            ->assertHasErrors();
    }
}
