<?php

namespace Tests\Feature;

use App\Http\Controllers\RapotQuranController;
use App\Models\Campus;
use App\Models\MonthlyTarget;
use App\Models\QuranClass;
use App\Models\Role;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\TahfidzDetail;
use App\Models\TahfidzReport;
use App\Models\TahsinAssessment;
use App\Models\TahsinReport;
use App\Models\User;
use App\Services\AccessControl;
use App\Support\QuranJuziyah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RapotQuranTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(AccessControl::class)->forget();

        parent::tearDown();
    }

    private function buatSantri(string $nama, ?Campus $campus = null): Student
    {
        $campus ??= Campus::create(['name' => 'Kampus Kahoi']);

        return Student::create([
            'campus_id' => $campus->id,
            'name' => $nama,
            'gender' => 'L',
            'grade_level' => 2,
            'kuttab' => 'Tamhidi',
            'status' => 'active',
        ]);
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/rapot-quran')
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_halaman_menampilkan_sidebar_guru_dan_lembar_leger_serta_juziyah(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ibrahim']);
        $campus = Campus::create(['name' => 'Kampus Monas']);
        $zaid = $this->buatSantri('Zaid bin Tsabit', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah 1',
            'teacher_id' => $guru->id,
        ]);
        $halaqah->students()->attach($zaid->id);

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee("Input Nilai &amp; Leger Rapot Qur'an", false)
            ->assertSee('Ustadz Ibrahim')
            ->assertSee('Zaid bin Tsabit')
            ->assertSee('Deskripsi Adab')
            ->assertSee('Juziyah Juz 30')
            ->assertSee('Juziyah Juz 29')
            ->assertSee('Juziyah Juz 1, 2, dst.')
            ->assertSee('Simpan Leger')
            ->assertSee('id="quran-surahs"', false)
            ->assertSee('list="quran-surahs"', false)
            ->assertSee('QS. Al-Fatihah')
            ->assertSee('QS. Al-Baqarah')
            ->assertSee('QS. An-Nas')
            ->assertSee('data-autosave', false)
            ->assertSee('type="tel"', false)
            ->assertDontSee('type="number"', false)
            ->assertSee('Cetak Semua Rapot Quran')
            ->assertSee('Cetak Rapot Quran')
            ->assertSee(route('rapot-quran.cetak', ['student' => $zaid->id, 'tahun_ajaran' => '2026/2027', 'semester' => 1]));

        $this->assertCount(114, QuranJuziyah::ALL_SURAHS);
    }

    public function test_auto_save_json_untuk_leger_dan_juziyah(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ibrahim']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Salman', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah 1',
            'teacher_id' => $guru->id,
        ]);
        $halaqah->students()->attach($santri->id);

        $this->actingAs($admin)
            ->postJson('/rapot-quran', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guru->id,
                'nilai' => [
                    $santri->id => [
                        'tahsin_achievement' => 'UMMI 3 Hal 12',
                        'tahsin_score' => 88,
                        'surahs' => [
                            0 => ['surah' => 'QS. Al-Ikhlas', 'score' => 95],
                        ],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'saved' => 1]);

        $this->assertDatabaseHas('tahsin_reports', [
            'student_id' => $santri->id,
            'level' => 'UMMI 3 Hal 12',
        ]);

        $this->actingAs($admin)
            ->postJson('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz30',
                'guru' => (string) $guru->id,
                'juziyah' => [
                    $santri->id => [0 => 98],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'saved' => 1]);

        $this->assertDatabaseHas('tahfidz_details', [
            'juz' => 30,
            'surah' => 'Al-Fatihah',
            'score' => 98,
        ]);
    }

    public function test_simpan_leger_adab_tahsin_tahfidz_dan_surah_setoran(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Zulfa Ulmiah']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Abdurrahman Rafi', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Tamhidi',
            'teacher_id' => $guru->id,
        ]);
        $halaqah->students()->attach($santri->id);

        $this->actingAs($admin)
            ->post('/rapot-quran', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guru->id,
                'nilai' => [
                    $santri->id => [
                        'adab_note' => 'Adab selama majelis sangat tertib.',
                        'tahsin_target' => 'UMMI 1 halaman 40',
                        'tahsin_achievement' => 'Ummi 2 Hal 11',
                        'tahsin_score' => 90,
                        'tahsin_note' => 'Melampaui target UMMI.',
                        'tahfidz_target' => 'Juz 30 (An Nashr)',
                        'tahfidz_achievement' => 'Juz 30 (Quraisy ayat 4)',
                        'tahfidz_status' => 'terlampaui',
                        'tahfidz_note' => 'Rutin murojaah di rumah.',
                        'surahs' => [
                            0 => ['surah' => 'QS. Al Fatihah', 'score' => 100],
                            1 => ['surah' => 'QS. Quraisy', 'score' => 95],
                        ],
                    ],
                ],
            ])
            ->assertRedirect(route('rapot-quran.index', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guru->id,
                'mode' => 'leger',
            ]));

        $tahsin = TahsinReport::where('student_id', $santri->id)->firstOrFail();
        $this->assertSame('Ummi 2 Hal 11', $tahsin->level);
        $this->assertSame($guru->id, $tahsin->quran_teacher_id);

        $adab = TahsinAssessment::where('tahsin_report_id', $tahsin->id)->where('aspect', 'Adab')->firstOrFail();
        $this->assertSame('Adab selama majelis sangat tertib.', $adab->note);

        $aspekTahsin = TahsinAssessment::where('tahsin_report_id', $tahsin->id)->where('aspect', 'Tahsin')->firstOrFail();
        $this->assertSame('UMMI 1 halaman 40', $aspekTahsin->target);
        $this->assertSame('Ummi 2 Hal 11', $aspekTahsin->achievement);
        $this->assertSame(90, $aspekTahsin->score);
        $this->assertSame('Mumtaz', $aspekTahsin->predikat);
        $this->assertSame('Melampaui target UMMI.', $aspekTahsin->note);

        $tahfidz = TahfidzReport::where('student_id', $santri->id)->firstOrFail();
        $this->assertSame('Juz 30 (An Nashr)', $tahfidz->target);
        $this->assertSame('Juz 30 (Quraisy ayat 4)', $tahfidz->achievement);
        $this->assertSame('terlampaui', $tahfidz->status);
        $this->assertSame('Rutin murojaah di rumah.', $tahfidz->note);

        $details = TahfidzDetail::where('tahfidz_report_id', $tahfidz->id)->whereNull('juz')->orderBy('sort_order')->get();
        $this->assertCount(2, $details);
        $this->assertSame('QS. Al Fatihah', $details[0]->surah);
        $this->assertSame(100, $details[0]->score);
        $this->assertSame('Mumtaz', $details[0]->predikat);
        $this->assertSame('QS. Quraisy', $details[1]->surah);
        $this->assertSame(95, $details[1]->score);
    }

    public function test_simpan_juziyah_juz30_juz29_dan_juz_halaman_tidak_saling_menimpa(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Metty Astuti']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Najwa Zhafirah', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Juziyah',
            'teacher_id' => $guru->id,
        ]);
        $halaqah->students()->attach($santri->id);

        // Simpan Juziyah Juz 30 (index 0 = Al-Fatihah, index 37 = An-Naba)
        $this->actingAs($admin)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz30',
                'guru' => (string) $guru->id,
                'juziyah' => [
                    $santri->id => [0 => 100, 37 => 85],
                ],
            ])
            ->assertRedirect();

        // Simpan Juziyah Juz 29 (index 0 = Al Mulk, index 10 = Al Mursalat)
        $this->actingAs($admin)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz29',
                'guru' => (string) $guru->id,
                'juziyah' => [
                    $santri->id => [0 => 90, 10 => 75],
                ],
            ])
            ->assertRedirect();

        // Simpan Juziyah Juz 1 per halaman (index 0 = Halaman 2, index 19 = Halaman 21)
        $this->actingAs($admin)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz_halaman',
                'juz' => 1,
                'guru' => (string) $guru->id,
                'juziyah' => [
                    $santri->id => [0 => 95, 19 => 80],
                ],
            ])
            ->assertRedirect();

        // Simpan Juziyah Juz 2 per halaman (index 0 = Halaman 22, index 19 = Halaman 41)
        $this->actingAs($admin)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz_halaman',
                'juz' => 2,
                'guru' => (string) $guru->id,
                'juziyah' => [
                    $santri->id => [0 => 92, 19 => 88],
                ],
            ])
            ->assertRedirect();

        $tahfidz = TahfidzReport::where('student_id', $santri->id)->firstOrFail();

        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 30, 'surah' => 'Al-Fatihah', 'score' => 100, 'predikat' => 'Mumtaz',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 30, 'surah' => 'An-Naba', 'score' => 85, 'predikat' => 'Jayyid Jiddan',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 29, 'surah' => 'Al Mulk', 'score' => 90, 'predikat' => 'Mumtaz',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 29, 'surah' => 'Al Mursalat', 'score' => 75, 'predikat' => 'Jayyid',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 1, 'surah' => 'Halaman 2', 'score' => 95, 'predikat' => 'Mumtaz',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 1, 'surah' => 'Halaman 21', 'score' => 80, 'predikat' => 'Jayyid Jiddan',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 2, 'surah' => 'Halaman 22', 'score' => 92, 'predikat' => 'Mumtaz',
        ]);
        $this->assertDatabaseHas('tahfidz_details', [
            'tahfidz_report_id' => $tahfidz->id, 'juz' => 2, 'surah' => 'Halaman 41', 'score' => 88, 'predikat' => 'Jayyid Jiddan',
        ]);

        // Cek layar Juziyah Juz 30, Juz 1, & Juz 2 merender kolom yang tepat.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz30&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Al-Fatihah')
            ->assertSee('An-Naba');

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz_halaman&juz=1&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Halaman 2')
            ->assertSee('Halaman 21')
            ->assertDontSee('Halaman 22');

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz_halaman&juz=2&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Halaman 22')
            ->assertSee('Halaman 41')
            ->assertDontSee('Halaman 21')
            ->assertSee('value="92"', false)
            ->assertSee('value="88"', false);

        // Cek rentang halaman Juz 3 dan Juz 28.
        $this->assertSame([42, 61], QuranJuziyah::juzPageRange(3));
        $this->assertSame('Halaman 542', QuranJuziyah::juzPages(28)[0]);
        $this->assertSame('Halaman 561', QuranJuziyah::juzPages(28)[19]);
    }

    public function test_cetak_rapot_quran_dan_lampiran_menghasilkan_pdf(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ibrahim', 'nip' => '201907 1 024']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Aisyah', $campus);

        $tahfidz = TahfidzReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guru->id,
            'target' => 'Juz 30',
            'achievement' => 'Juz 30 Selesai',
            'status' => 'terlampaui',
        ]);
        TahfidzDetail::create([
            'tahfidz_report_id' => $tahfidz->id,
            'surah' => 'Al-Fatihah',
            'juz' => 30,
            'score' => 100,
            'predikat' => 'Mumtaz',
            'sort_order' => 1,
        ]);

        $this->actingAs($admin)
            ->get('/rapot-quran/cetak/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/rapot-quran/cetak/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1&jenis=lengkap')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/rapot-quran/lampiran/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1&juz=30')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/rapot-quran/lampiran/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        foreach (['rapot', 'lampiran', 'lengkap', 'leger'] as $jenis) {
            $this->actingAs($admin)
                ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru='.$guru->id.'&jenis='.$jenis)
                ->assertSuccessful()
                ->assertHeader('content-type', 'application/pdf');
        }

        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru=all&jenis=lengkap')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        // Guru lain dapat membantu mencetak santri binaan guru lain.
        $guruLain = User::factory()->create(['role' => 'tutor']);
        $this->actingAs($guruLain)
            ->get('/rapot-quran/cetak/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        // Orang tua tidak boleh mencetak lewat endpoint input ini.
        $ortu = User::factory()->create(['role' => 'parent']);
        $this->actingAs($ortu)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&jenis=rapot')
            ->assertForbidden();
    }

    public function test_cetak_massal_banyak_santri_diproses_bertahap_per_potongan(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ibrahim']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Besar',
            'teacher_id' => $guru->id,
        ]);

        // 10 santri (> PRINT_CHUNK_SIZE = 8) → 2 bagian.
        for ($i = 1; $i <= 10; $i++) {
            $s = $this->buatSantri("Santri {$i}", $campus);
            $halaqah->students()->attach($s->id);
        }

        // Tanpa ?part → kembalikan halaman pemroses bertahap.
        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru=all&jenis=rapot')
            ->assertSuccessful()
            ->assertSee('Cetak Bertahap (Partial)')
            ->assertSee('10 santri')
            ->assertSee('2 bagian')
            ->assertSee('part=1')
            ->assertSee('part=2');

        // Tiap potongan mengembalikan PDF ringan.
        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru=all&jenis=rapot&part=1')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru=all&jenis=rapot&part=2')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        // Lampiran kosong pada potongan mengembalikan 204 No Content agar dilewati bersih.
        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru=all&jenis=lampiran&juz=30&part=1')
            ->assertNoContent();
    }

    public function test_kuttab_mengambil_dari_rombel_dan_nitp_selalu_tampil(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Akhmad Yudha', 'nip' => 'NITP. 201907 1 024']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Ibnu Nabil Abimanyu',
            'nis' => '210206',
            'gender' => 'L',
            'grade_level' => 5,
            'kuttab' => null,
            'status' => 'active',
        ]);

        $rombel = Rombel::create([
            'campus_id' => $campus->id,
            'name' => 'Khaamis Alif 5A',
            'academic_year' => '2026/2027',
            'level' => 'Khaamis',
            'paralel' => 'Alif',
            'code' => '5A',
        ]);
        $rombel->students()->attach($santri->id);

        TahsinReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'quran_teacher_id' => $guru->id,
            'level' => "Al Qur'an",
        ]);

        // Tampilan halaman menampilkan nama rombel di bawah nama santri.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee('Ibnu Nabil Abimanyu')
            ->assertSee('Khaamis Alif')
            ->assertDontSee('Khaamis Alif 5A');

        // Render template PDF langsung untuk memeriksa teks KUTTAB (rombel) dan NITP.
        $controller = app(RapotQuranController::class);
        $method = new \ReflectionMethod($controller, 'buildStudentSheets');
        $sheets = $method->invoke($controller, $santri, '2026/2027', 1, 'rapot', null);

        $html = view('rapot-quran.pdf-bundle', ['sheets' => $sheets])->render();
        $this->assertStringContainsString('Khaamis Alif', $html);
        $this->assertStringNotContainsString('Khaamis Alif 5A', $html);
        $this->assertStringContainsString('NITP. 201907 1 024', $html);
        $this->assertStringNotContainsString('NITP. NITP.', $html);
        $this->assertStringContainsString('NITP. ...........................', $html);
    }

    public function test_rapot_dikelompokkan_per_sidebar_guru_quran(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guruA = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ahmad']);
        $guruB = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadzah Fatimah']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $santriHalaqah = $this->buatSantri('Santri Halaqah', $campus);
        $santriLangsung = $this->buatSantri('Santri Langsung', $campus);
        $santriTanpaGuru = $this->buatSantri('Santri Tanpa Guru', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Abu Bakar',
            'teacher_id' => $guruA->id,
        ]);
        $halaqah->students()->attach($santriHalaqah->id);

        TahfidzReport::create([
            'student_id' => $santriLangsung->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guruB->id,
        ]);
        TahsinReport::create([
            'student_id' => $santriTanpaGuru->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'created_by' => $admin->id,
        ]);

        // Default membuka guru pertama (A-Z), tanpa guru di urutan terakhir.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSeeInOrder([
                'Ustadz Ahmad',
                'Ustadzah Fatimah',
                "Belum Ada Guru Qur'an",
                'Halaqah: Halaqah Abu Bakar',
                'Santri Halaqah',
            ])
            ->assertSee('<strong>Santri Halaqah</strong>', false)
            ->assertDontSee('<strong>Santri Langsung</strong>', false)
            ->assertDontSee('<strong>Santri Tanpa Guru</strong>', false);

        // Pindah ke guru kedua.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruB->id)
            ->assertSuccessful()
            ->assertSee('<strong>Santri Langsung</strong>', false)
            ->assertDontSee('<strong>Santri Halaqah</strong>', false)
            ->assertDontSee('<strong>Santri Tanpa Guru</strong>', false);

        // Guru melihat seluruh Guru Qur'an di sidebar agar dapat saling membantu input nilai,
        // dengan kelompok miliknya terbuka terlebih dahulu secara default.
        $this->actingAs($guruA)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSeeInOrder([
                'Ustadz Ahmad',
                'Ustadzah Fatimah',
                "Belum Ada Guru Qur'an",
                'Santri Halaqah',
            ])
            ->assertSee('<strong>Santri Halaqah</strong>', false);

        // Guru A dapat membuka daftar santri milik Guru B dan membantu menginput nilainya.
        $this->actingAs($guruA)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruB->id)
            ->assertSuccessful()
            ->assertSee('<strong>Santri Langsung</strong>', false)
            ->assertDontSee('<strong>Santri Halaqah</strong>', false);

        $this->actingAs($guruA)
            ->post('/rapot-quran', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guruB->id,
                'nilai' => [
                    $santriLangsung->id => ['tahsin_achievement' => 'UMMI 4 Hal 10'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tahsin_reports', [
            'student_id' => $santriLangsung->id,
            'quran_teacher_id' => $guruB->id,
            'level' => 'UMMI 4 Hal 10',
        ]);
    }

    public function test_orang_tua_dan_peran_tanpa_hak_akses_ditolak(): void
    {
        $ortu = User::factory()->create(['role' => 'parent']);
        $this->actingAs($ortu)->get('/rapot-quran')->assertForbidden();
        $this->actingAs($ortu)->post('/rapot-quran', [
            'tahun_ajaran' => '2026/2027',
            'semester' => 1,
        ])->assertForbidden();

        $studentUser = User::factory()->create(['role' => 'student']);
        $this->actingAs($studentUser)->get('/rapot-quran')->assertForbidden();

        $role = Role::create(['key' => 'bendahara', 'name' => 'Bendahara', 'panel' => 'admin']);
        $role->syncPermissions(['bills']);
        $bendahara = User::factory()->create(['role' => 'bendahara']);
        $this->actingAs($bendahara)->get('/rapot-quran')->assertForbidden();
    }

    public function test_menu_rapot_quran_muncul_di_panel_admin(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($admin)
            ->get('/admin')
            ->assertSuccessful()
            ->assertSee('Rapot Quran')
            ->assertSee('href="'.route('rapot-quran.index').'"', false);
    }

    public function test_menu_rapot_quran_muncul_di_panel_guru(): void
    {
        $tutor = User::factory()->create(['role' => 'tutor']);
        $this->actingAs($tutor)
            ->get('/guru')
            ->assertSuccessful()
            ->assertSee('Rapot Quran')
            ->assertSee('href="'.route('rapot-quran.index').'"', false);
    }

    public function test_menu_rapot_quran_tidak_muncul_di_panel_ortu(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $this->actingAs($parent)
            ->get('/ortu')
            ->assertSuccessful()
            ->assertDontSee('href="'.route('rapot-quran.index').'"', false);
    }

    public function test_menu_rapot_quran_tersembunyi_untuk_peran_admin_tanpa_izin_rapot(): void
    {
        $role = Role::create(['key' => 'bendahara', 'name' => 'Bendahara', 'panel' => 'admin']);
        $role->syncPermissions(['bills']);
        $bendahara = User::factory()->create(['role' => 'bendahara']);

        $this->actingAs($bendahara)
            ->get('/admin')
            ->assertSuccessful()
            ->assertDontSee(route('rapot-quran.index'), false);
    }

    public function test_admin_dan_super_admin_dapat_menentukan_guru_dan_santri_pada_rapot_quran(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $roleAdmin = Role::create(['key' => 'admin_akademik', 'name' => 'Admin Akademik', 'panel' => 'admin']);
        $roleAdmin->syncPermissions(['tahsin-reports']);
        $admin = User::factory()->create(['role' => 'admin_akademik']);

        $guruA = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ahmad']);
        $guruB = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadzah Maryam']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $santri1 = $this->buatSantri('Bilal bin Rabah', $campus);
        $santri2 = $this->buatSantri('Salman Al Farisi', $campus);
        $santri3 = $this->buatSantri('Umar Al Faruq', $campus);

        // Awal kosong: super admin melihat tombol tentukan guru & santri.
        $this->actingAs($superAdmin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee('Atur Guru &amp; Santri', false)
            ->assertSee('id="assign-modal"', false);

        // Super admin menentukan Guru A + Santri 1 & 2.
        $this->actingAs($superAdmin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $guruA->id,
                'halaqah_name' => 'Halaqah Abu Bakar',
                'student_ids' => [$santri1->id, $santri2->id],
            ])
            ->assertRedirect(route('rapot-quran.index', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guruA->id,
                'mode' => 'leger',
            ]));

        // Admin (non-super_admin tapi berizin rapot) menentukan Guru B + Santri 3.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $guruB->id,
                'student_ids' => [$santri3->id],
                'keep_open' => 1,
            ])
            ->assertRedirect(route('rapot-quran.index', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guruB->id,
                'mode' => 'leger',
                'kelola' => '1',
                'kelola_guru' => (string) $guruB->id,
            ]));

        $this->assertDatabaseHas('quran_classes', [
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Abu Bakar',
            'teacher_id' => $guruA->id,
        ]);
        $this->assertDatabaseHas('quran_classes', [
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Ustadzah Maryam',
            'teacher_id' => $guruB->id,
        ]);

        // Guru A login: melihat seluruh guru di sidebar (termasuk Guru B) dan bisa membuka santri Guru B,
        // tetapi TIDAK melihat UI pengaturan Atur Guru & Santri (khusus admin/super admin).
        $this->actingAs($guruA)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee('Ustadz Ahmad')
            ->assertSee('Ustadzah Maryam')
            ->assertSee('Bilal bin Rabah')
            ->assertSee('Salman Al Farisi')
            ->assertDontSee('Atur Guru &amp; Santri', false)
            ->assertDontSee('id="assign-modal"', false);

        $this->actingAs($guruA)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruB->id)
            ->assertSuccessful()
            ->assertSee('Umar Al Faruq')
            ->assertDontSee('id="assign-modal"', false);

        // Guru tidak boleh mengubah penugasan (khusus admin/super admin).
        $this->actingAs($guruA)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $guruA->id,
                'student_ids' => [$santri3->id],
            ])
            ->assertForbidden();

        $this->actingAs($guruA)
            ->delete('/rapot-quran/penugasan/'.$guruB->id, [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
            ])
            ->assertForbidden();
    }

    public function test_admin_memindahkan_dan_melepas_santri_menyinkronkan_halaqah_dan_rapot(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guruA = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ahmad']);
        $guruB = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Yusuf']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Hamzah', $campus);

        $halaqahA = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah A',
            'teacher_id' => $guruA->id,
        ]);
        $halaqahA->students()->attach($santri->id);

        $tahsin = TahsinReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'quran_teacher_id' => $guruA->id,
            'level' => 'UMMI 3',
        ]);
        $tahfidz = TahfidzReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guruA->id,
            'target' => 'Juz 30',
        ]);

        // Pindahkan Hamzah dari Guru A ke Guru B.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $guruB->id,
                'student_ids' => [$santri->id],
            ])
            ->assertRedirect();

        $this->assertFalse($halaqahA->fresh()->students()->where('students.id', $santri->id)->exists());
        $this->assertSame($guruB->id, $tahsin->fresh()->quran_teacher_id);
        $this->assertSame($guruB->id, $tahfidz->fresh()->examiner_id);

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruB->id)
            ->assertSuccessful()
            ->assertSee('<strong>Hamzah</strong>', false);

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruA->id)
            ->assertSuccessful()
            ->assertDontSee('<strong>Hamzah</strong>', false);

        // Lepas Hamzah dari Guru B: nilai tetap utuh, guru pada rapot dikosongkan.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $guruB->id,
                'student_ids' => [],
            ])
            ->assertRedirect();

        $this->assertNull($tahsin->fresh()->quran_teacher_id);
        $this->assertNull($tahfidz->fresh()->examiner_id);
        $this->assertSame('UMMI 3', $tahsin->fresh()->level);
    }

    public function test_admin_hapus_guru_menjaga_nilai_dan_target_bulanan_serta_menolak_ortu_sebagai_guru(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guruA = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Hasan']);
        $guruB = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Husain']);
        $ortu = User::factory()->create(['role' => 'parent', 'name' => 'Bapak Wali']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Khalid', $campus);

        // Orang tua tidak boleh ditetapkan sebagai Guru Qur'an.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'teacher_id' => $ortu->id,
                'student_ids' => [$santri->id],
            ])
            ->assertSessionHasErrors('teacher_id');

        $halaqahTanpaTarget = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Hasan',
            'teacher_id' => $guruA->id,
        ]);
        $halaqahTanpaTarget->students()->attach($santri->id);

        $tahsin = TahsinReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'quran_teacher_id' => $guruA->id,
            'level' => 'UMMI 4',
        ]);

        $halaqahDenganTarget = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Husain',
            'teacher_id' => $guruB->id,
        ]);
        MonthlyTarget::create([
            'quran_class_id' => $halaqahDenganTarget->id,
            'year' => 2026,
            'month' => 8,
            'semester' => 1,
            'target' => 'Juz 30',
        ]);

        $this->actingAs($admin)
            ->delete('/rapot-quran/penugasan/'.$guruA->id, [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('quran_classes', ['id' => $halaqahTanpaTarget->id]);
        $this->assertNull($tahsin->fresh()->quran_teacher_id);
        $this->assertSame('UMMI 4', $tahsin->fresh()->level);

        $this->actingAs($admin)
            ->delete('/rapot-quran/penugasan/'.$guruB->id, [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
            ])
            ->assertRedirect();

        // Halaqah yang sudah punya target bulanan tetap dipertahankan dengan teacher_id null.
        $this->assertDatabaseHas('quran_classes', [
            'id' => $halaqahDenganTarget->id,
            'teacher_id' => null,
        ]);
        $this->assertDatabaseHas('monthly_targets', [
            'quran_class_id' => $halaqahDenganTarget->id,
        ]);
    }

    public function test_admin_menyimpan_penugasan_semua_guru_sekaligus(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guruA = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ali']);
        $guruB = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Zaid']);
        $guruC = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadzah Fatimah']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $santri1 = $this->buatSantri('Thalhah', $campus);
        $santri2 = $this->buatSantri('Zubair', $campus);
        $santri3 = $this->buatSantri('Saad', $campus);

        // Modal hanya menampilkan satu tombol Simpan (tidak lagi dua tombol).
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee('id="assign-save-btn"', false)
            ->assertDontSee('Simpan &amp; Atur Guru Lain', false)
            ->assertDontSee('Simpan &amp; Tutup', false);

        // Simpan awal dua guru sekaligus via assignments_json (seperti form modal).
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'active_teacher_id' => $guruB->id,
                'assignments_json' => json_encode([
                    [
                        'teacher_id' => $guruA->id,
                        'halaqah_name' => 'Halaqah Ali',
                        'campus_id' => $campus->id,
                        'student_ids' => [$santri1->id],
                    ],
                    [
                        'teacher_id' => $guruB->id,
                        'halaqah_name' => 'Halaqah Zaid',
                        'campus_id' => $campus->id,
                        'student_ids' => [$santri2->id],
                    ],
                ]),
            ])
            ->assertRedirect(route('rapot-quran.index', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guruB->id,
                'mode' => 'leger',
            ]))
            ->assertSessionHas('status', "Penugasan 2 Guru Qur'an (2 santri) tersimpan.");

        $tahsin1 = TahsinReport::create([
            'student_id' => $santri1->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'quran_teacher_id' => $guruA->id,
            'level' => 'UMMI 2',
        ]);
        $tahfidz2 = TahfidzReport::create([
            'student_id' => $santri2->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guruB->id,
            'target' => 'Juz 30',
        ]);

        // Tukar santri antara Guru A & Guru B sekaligus tambah Guru C dalam satu kali simpan.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'active_teacher_id' => $guruC->id,
                'assignments_json' => json_encode([
                    [
                        'teacher_id' => $guruA->id,
                        'halaqah_name' => 'Halaqah Ali',
                        'campus_id' => $campus->id,
                        'student_ids' => [$santri2->id],
                    ],
                    [
                        'teacher_id' => $guruB->id,
                        'halaqah_name' => 'Halaqah Zaid',
                        'campus_id' => $campus->id,
                        'student_ids' => [$santri1->id],
                    ],
                    [
                        'teacher_id' => $guruC->id,
                        'halaqah_name' => 'Halaqah Fatimah',
                        'campus_id' => $campus->id,
                        'student_ids' => [$santri3->id],
                    ],
                ]),
            ])
            ->assertRedirect();

        $kelasA = QuranClass::query()->where('academic_year', '2026/2027')->where('teacher_id', $guruA->id)->firstOrFail();
        $kelasB = QuranClass::query()->where('academic_year', '2026/2027')->where('teacher_id', $guruB->id)->firstOrFail();
        $kelasC = QuranClass::query()->where('academic_year', '2026/2027')->where('teacher_id', $guruC->id)->firstOrFail();

        $this->assertEquals([$santri2->id], $kelasA->students()->pluck('students.id')->all());
        $this->assertEquals([$santri1->id], $kelasB->students()->pluck('students.id')->all());
        $this->assertEquals([$santri3->id], $kelasC->students()->pluck('students.id')->all());
        $this->assertSame($guruB->id, $tahsin1->fresh()->quran_teacher_id);
        $this->assertSame($guruA->id, $tahfidz2->fresh()->examiner_id);

        // Santri yang sama tidak boleh ditetapkan ke dua guru sekaligus.
        $this->actingAs($admin)
            ->post('/rapot-quran/penugasan', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'assignments' => [
                    ['teacher_id' => $guruA->id, 'student_ids' => [$santri1->id]],
                    ['teacher_id' => $guruB->id, 'student_ids' => [$santri1->id]],
                ],
            ])
            ->assertSessionHasErrors('assignments');
    }

    public function test_pagination_hanya_aktif_untuk_unassigned_dan_tidak_untuk_guru_quran(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ibrahim']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Ibrahim',
            'teacher_id' => $guru->id,
        ]);

        // 30 santri belum punya guru Qur'an (punya rapot tanpa guru) + 30 santri sudah punya guru Qur'an.
        for ($i = 1; $i <= 30; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $unassigned = $this->buatSantri("Santri Lepas {$num}", $campus);
            TahsinReport::create([
                'student_id' => $unassigned->id,
                'semester' => 1,
                'academic_year' => '2026/2027',
                'quran_teacher_id' => null,
                'created_by' => $admin->id,
                'level' => 'UMMI 1',
            ]);

            $assigned = $this->buatSantri("Santri Binaan {$num}", $campus);
            $halaqah->students()->attach($assigned->id);
        }

        // Unassigned halaman 1: hanya 25 baris input pertama dan muncul bar pagination.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=leger&guru=unassigned')
            ->assertSuccessful()
            ->assertSee('Menampilkan 1–25 dari 30 santri')
            ->assertSee('class="table-pagination"', false)
            ->assertSee('<strong>Santri Lepas 01</strong>', false)
            ->assertSee('<strong>Santri Lepas 25</strong>', false)
            ->assertDontSee('<strong>Santri Lepas 26</strong>', false);

        // Unassigned halaman 2: menampilkan sisa 5 santri (26–30).
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=leger&guru=unassigned&page=2')
            ->assertSuccessful()
            ->assertSee('Menampilkan 26–30 dari 30 santri')
            ->assertSee('<strong>Santri Lepas 26</strong>', false)
            ->assertSee('<strong>Santri Lepas 30</strong>', false)
            ->assertDontSee('<strong>Santri Lepas 01</strong>', false);

        // Guru Qur'an terpilih (30 santri): TIDAK pakai pagination, semua 30 baris tampil langsung.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=leger&guru='.$guru->id)
            ->assertSuccessful()
            ->assertDontSee('class="table-pagination"', false)
            ->assertSee('<strong>Santri Binaan 01</strong>', false)
            ->assertSee('<strong>Santri Binaan 30</strong>', false);
    }

    public function test_simpan_dan_tampil_lebih_dari_10_hafalan_surah(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Sulaiman']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Abdurrahman', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Sulaiman',
            'teacher_id' => $guru->id,
        ]);
        $halaqah->students()->attach($santri->id);

        $surahs = [];
        for ($i = 1; $i <= 13; $i++) {
            $surahs[] = ['surah' => "Surah Uji {$i}", 'score' => 80 + ($i % 15)];
        }

        $this->actingAs($admin)
            ->post('/rapot-quran', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'guru' => (string) $guru->id,
                'nilai' => [
                    $santri->id => [
                        'tahfidz_target' => 'Juz 30',
                        'surahs' => $surahs,
                    ],
                ],
            ])
            ->assertRedirect();

        $report = TahfidzReport::query()
            ->where('student_id', $santri->id)
            ->where('academic_year', '2026/2027')
            ->where('semester', 1)
            ->firstOrFail();

        $savedSurahs = $report->details()->whereNull('juz')->orderBy('sort_order')->pluck('surah')->all();
        $this->assertCount(13, $savedSurahs);
        $this->assertSame('Surah Uji 1', $savedSurahs[0]);
        $this->assertSame('Surah Uji 13', $savedSurahs[12]);

        // Halaman menampilkan seluruh 13 slot beserta tombol + Tambah Hafalan.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=leger&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Isi Surah (13/13)')
            ->assertSee('Surah Uji 13')
            ->assertSee('+ Tambah Hafalan');

        // Santri dengan sedikit surah tetap punya rincian di lampiran; verifikasi lewat jenis 'lengkap' di bawah.
        $santriSedikit = $this->buatSantri('Muadz', $campus);
        $halaqah->students()->attach($santriSedikit->id);
        $reportSedikit = TahfidzReport::create([
            'student_id' => $santriSedikit->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guru->id,
            'created_by' => $admin->id,
        ]);
        TahfidzDetail::create([
            'tahfidz_report_id' => $reportSedikit->id,
            'surah' => 'An Naba',
            'juz' => null,
            'score' => 92,
            'sort_order' => 1,
        ]);

        $controller = app(RapotQuranController::class);
        $method = new \ReflectionMethod($controller, 'buildStudentsSheets');
        $method->setAccessible(true);

        $sheets = $method->invoke(
            $controller,
            collect([$santri, $santriSedikit]),
            '2026/2027',
            1,
            'rapot',
            null,
        );

        // Jenis rapot kini tanpa daftar surah; rincian nilai surah hanya tampil di lampiran.
        $this->assertCount(2, $sheets);
        $this->assertSame('rapot', $sheets[0]['type']);
        $this->assertArrayNotHasKey('surahs', $sheets[0]);
        $this->assertArrayNotHasKey('separateSurahCount', $sheets[0]);
        $this->assertSame('rapot', $sheets[1]['type']);
        $this->assertArrayNotHasKey('surahs', $sheets[1]);

        $sheetsLengkap = $method->invoke(
            $controller,
            collect([$santri, $santriSedikit]),
            '2026/2027',
            1,
            'lengkap',
            null,
        );

        // Jenis lengkap: per santri lembar rapot + lampiran rincian surah (juz null).
        $this->assertCount(4, $sheetsLengkap);
        $this->assertSame('lampiran', $sheetsLengkap[1]['type']);
        $this->assertSame("TAHFIDZUL QUR'AN — RINCIAN NILAI SURAH", $sheetsLengkap[1]['subtitle']);
        $this->assertCount(13, $sheetsLengkap[1]['details']);
        $this->assertCount(1, $sheetsLengkap[3]['details']);

        $renderedHtml = view('rapot-quran.pdf-bundle', ['sheets' => $sheetsLengkap])->render();
        $decodedHtml = html_entity_decode($renderedHtml, ENT_QUOTES, 'UTF-8');
        $this->assertStringNotContainsString('Rincian nilai hafalan', $decodedHtml);
        $this->assertStringContainsString("TAHFIDZUL QUR'AN — RINCIAN NILAI SURAH", $decodedHtml);
        $this->assertStringContainsString('Surah Uji 13', $decodedHtml);

        $this->actingAs($admin)
            ->get('/rapot-quran/cetak-semua?tahun_ajaran=2026/2027&semester=1&guru='.$guru->id.'&jenis=rapot')
            ->assertSuccessful()
            ->assertHeader('content-type', 'application/pdf');

        // Dialog tanggal cetak: klik link cetak memunculkan dialog pengatur tanggal PDF.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=leger&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('id="print-date-dialog"', false)
            ->assertSee('data-print-date', false);

        $tanggalMethod = new \ReflectionMethod($controller, 'formatTanggalCetak');
        $tanggalMethod->setAccessible(true);
        $defaultHariIni = $tanggalMethod->invoke($controller, \Illuminate\Http\Request::create('/rapot-quran', 'GET', []));
        $this->assertSame('15 Januari 2026', $tanggalMethod->invoke($controller, \Illuminate\Http\Request::create('/rapot-quran', 'GET', ['tanggal' => '2026-01-15'])));
        $this->assertSame($defaultHariIni, $tanggalMethod->invoke($controller, \Illuminate\Http\Request::create('/rapot-quran', 'GET', ['tanggal' => '2026-99-99'])));
        $this->assertSame($defaultHariIni, $tanggalMethod->invoke($controller, \Illuminate\Http\Request::create('/rapot-quran', 'GET', ['tanggal' => '12/01/2026'])));
    }

    public function test_penguji_juziyah_per_santri_default_dan_guru_lain(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'name' => 'Admin Kuttab']);
        $guruQuran = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadz Ibrahim', 'nip' => '201907 1 024']);
        $pengujiLain = User::factory()->create(['role' => 'tutor', 'name' => 'Ustadzah Metty', 'nip' => '201607 2 014']);
        $ortu = User::factory()->create(['role' => 'parent', 'name' => 'Wali Santri']);
        $campus = Campus::create(['name' => 'Kampus Kahoi']);
        $santri = $this->buatSantri('Fatimah Azzahra', $campus);

        $halaqah = QuranClass::create([
            'campus_id' => $campus->id,
            'academic_year' => '2026/2027',
            'name' => 'Halaqah Khadijah',
            'teacher_id' => $guruQuran->id,
        ]);
        $halaqah->students()->attach($santri->id);

        // Layar Juziyah menampilkan dropdown dengan default Guru Qur'an + opsi guru lain (tanpa ortu).
        $this->actingAs($guruQuran)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz_halaman&juz=2&guru='.$guruQuran->id)
            ->assertSuccessful()
            ->assertSee('Penguji Juziyah')
            ->assertSee("Guru Qur'an (Ustadz Ibrahim)")
            ->assertSee('Ustadzah Metty')
            ->assertDontSee('Wali Santri');

        // Simpan Juz 30 dengan penguji default ("" = Guru Qur'an).
        $this->actingAs($guruQuran)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz30',
                'guru' => (string) $guruQuran->id,
                'juziyah_examiners' => [
                    $santri->id => '',
                ],
                'juziyah' => [
                    $santri->id => array_combine(range(0, 37), array_fill(0, 38, 98)),
                ],
            ])
            ->assertRedirect();

        // Simpan Juz 2 (lengkap, 20 halaman) dengan penguji guru lain (Ustadzah Metty).
        $this->actingAs($guruQuran)
            ->post('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz_halaman',
                'juz' => 2,
                'guru' => (string) $guruQuran->id,
                'juziyah_examiners' => [
                    $santri->id => $pengujiLain->id,
                ],
                'juziyah' => [
                    $santri->id => array_combine(range(0, 19), array_fill(0, 20, 91)),
                ],
            ])
            ->assertRedirect();

        $tahfidz = TahfidzReport::where('student_id', $santri->id)->firstOrFail();

        // Pengelompokan guru utama tetap Ustadz Ibrahim; penguji khusus Juz 2 = Ustadzah Metty; Juz 30 = default (null).
        $this->assertSame($guruQuran->id, $tahfidz->examiner_id);
        $this->assertNull($tahfidz->examinerIdForJuz(30));
        $this->assertSame($pengujiLain->id, $tahfidz->examinerIdForJuz(2));

        // Cek lembar cetak lengkap: Rapot Utama & Lampiran Juz 30 bertanda tangan Ustadz Ibrahim,
        // sedangkan Lampiran Juz 2 bertanda tangan Ustadzah Metty beserta NITP-nya.
        $controller = app(RapotQuranController::class);
        $method = new \ReflectionMethod($controller, 'buildStudentsSheets');
        $method->setAccessible(true);

        $sheets = $method->invoke(
            $controller,
            collect([$santri]),
            '2026/2027',
            1,
            'lengkap',
            null,
        );

        $this->assertCount(3, $sheets);
        // 0 = rapot utama, 1 = lampiran juz 30 (sortKeysDesc), 2 = lampiran juz 2
        $this->assertSame('rapot', $sheets[0]['type']);
        $this->assertSame($guruQuran->id, $sheets[0]['teacher']?->id);

        $this->assertSame('lampiran', $sheets[1]['type']);
        $this->assertSame(30, $sheets[1]['juz']);
        $this->assertSame($guruQuran->id, $sheets[1]['teacher']?->id);
        $this->assertSame('NITP. 201907 1 024', $sheets[1]['teacherNitp']);

        $this->assertSame('lampiran', $sheets[2]['type']);
        $this->assertSame(2, $sheets[2]['juz']);
        $this->assertSame($pengujiLain->id, $sheets[2]['teacher']?->id);
        $this->assertSame('NITP. 201607 2 014', $sheets[2]['teacherNitp']);

        // Mengembalikan dropdown Juz 2 ke default ("") menghapus override penguji.
        $this->actingAs($guruQuran)
            ->postJson('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz_halaman',
                'juz' => 2,
                'guru' => (string) $guruQuran->id,
                'juziyah_examiners' => [
                    $santri->id => '',
                ],
                'juziyah' => [
                    $santri->id => [0 => 91],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNull($tahfidz->fresh()->examinerIdForJuz(2));

        // Menolak akun orang tua sebagai penguji juziyah.
        $this->actingAs($admin)
            ->postJson('/rapot-quran/juziyah', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'mode' => 'juz_halaman',
                'juz' => 2,
                'guru' => (string) $guruQuran->id,
                'juziyah_examiners' => [
                    $santri->id => $ortu->id,
                ],
                'juziyah' => [
                    $santri->id => [0 => 91],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('juziyah_examiners');
    }

    public function test_juz_belum_lengkap_tercatat_di_halaman_utama_bukan_lampiran(): void
    {
        $guru = User::factory()->create(['role' => 'tutor', 'name' => 'Guru Qur\'an']);
        $santri = $this->buatSantri('Utsman');

        $tahfidz = TahfidzReport::create([
            'student_id' => $santri->id,
            'semester' => 1,
            'academic_year' => '2026/2027',
            'examiner_id' => $guru->id,
        ]);

        // Juz 1 lengkap (Halaman 2–21, semua item terisi) → dianggap juziyah → lampiran.
        foreach (QuranJuziyah::juzPages(1) as $idx => $halaman) {
            TahfidzDetail::create([
                'tahfidz_report_id' => $tahfidz->id,
                'surah' => $halaman,
                'juz' => 1,
                'score' => 90,
                'predikat' => 'Mumtaz',
                'sort_order' => $idx + 1,
            ]);
        }

        // Juz 2 belum lengkap (baru Halaman 22–24) → bukan juziyah → bukan lampiran.
        foreach (['Halaman 22', 'Halaman 23', 'Halaman 24'] as $idx => $halaman) {
            TahfidzDetail::create([
                'tahfidz_report_id' => $tahfidz->id,
                'surah' => $halaman,
                'juz' => 2,
                'score' => 92,
                'predikat' => 'Mumtaz',
                'sort_order' => $idx + 1,
            ]);
        }

        $controller = app(RapotQuranController::class);
        $method = new \ReflectionMethod($controller, 'buildStudentSheets');
        $sheets = $method->invoke($controller, $santri, '2026/2027', 1, 'lengkap', null);

        // Cetak 'lengkap': 1 lembar rapot + lampiran hanya untuk juz lengkap (Juz 1).
        $this->assertSame(['rapot', 'lampiran'], collect($sheets)->pluck('type')->all());
        $this->assertSame(1, $sheets[1]['juz']);

        // Juz 2 (belum lengkap) tercatat di lembar rapot utama beserta nilainya.
        $progres = $sheets[0]['juziyahProgres'];
        $this->assertCount(1, $progres);
        $this->assertSame('Juz 2 — Hal. 22 s.d. 24 (3 dari 20 halaman)', $progres[0]['label']);
        $this->assertCount(3, $progres[0]['items']);
        $this->assertSame('Mumtaz', $progres[0]['predikat']);

        // Render PDF: progres Juz 2 tampil di lembar utama, bukan di lampiran.
        $html = view('rapot-quran.pdf-bundle', ['sheets' => $sheets])->render();
        $this->assertStringContainsString('Juz 2 — Hal. 22 s.d. 24', $html);
        $this->assertStringContainsString('TAHFIDZ JUZIYAH — JUZ BELUM LENGKAP', $html);
        $this->assertStringNotContainsString('JUZ 2', $html);

        // Cetak lampiran ?juz=2 tidak mengeluarkan lembar apa pun (juz belum lengkap).
        $this->assertSame([], $method->invoke($controller, $santri, '2026/2027', 1, 'lampiran', 2));
    }
}
