<?php

namespace Tests\Feature;

use App\Http\Controllers\RapotQuranController;
use App\Models\Campus;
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

        // Cek layar Juziyah Juz 30 & Juz 1 merender kolom yang tepat.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz30&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Al-Fatihah')
            ->assertSee('An-Naba');

        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&mode=juz_halaman&juz=1&guru='.$guru->id)
            ->assertSuccessful()
            ->assertSee('Halaman 2')
            ->assertSee('Halaman 21');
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

        // Guru lain tidak boleh mencetak santri yang bukan binaannya.
        $guruLain = User::factory()->create(['role' => 'tutor']);
        $this->actingAs($guruLain)
            ->get('/rapot-quran/cetak/'.$santri->id.'?tahun_ajaran=2026/2027&semester=1')
            ->assertForbidden();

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
            'parallel' => 'Alif',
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
            ->assertSee('Khaamis Alif 5A');

        // Render template PDF langsung untuk memeriksa teks KUTTAB (rombel) dan NITP.
        $controller = app(RapotQuranController::class);
        $method = new \ReflectionMethod($controller, 'buildStudentSheets');
        $sheets = $method->invoke($controller, $santri, '2026/2027', 1, 'rapot', null);

        $html = view('rapot-quran.pdf-bundle', ['sheets' => $sheets])->render();
        $this->assertStringContainsString('Khaamis Alif 5A', $html);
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
            ->assertDontSee('Santri Langsung')
            ->assertDontSee('Santri Tanpa Guru');

        // Pindah ke guru kedua.
        $this->actingAs($admin)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1&guru='.$guruB->id)
            ->assertSuccessful()
            ->assertSee('Santri Langsung')
            ->assertDontSee('Santri Halaqah')
            ->assertDontSee('Santri Tanpa Guru');

        // Guru hanya bisa melihat & menyimpan santri binaannya sendiri.
        $this->actingAs($guruA)
            ->get('/rapot-quran?tahun_ajaran=2026/2027&semester=1')
            ->assertSuccessful()
            ->assertSee('Santri Halaqah')
            ->assertDontSee('Santri Langsung');

        $this->actingAs($guruA)
            ->post('/rapot-quran', [
                'tahun_ajaran' => '2026/2027',
                'semester' => 1,
                'nilai' => [
                    $santriLangsung->id => ['tahsin_achievement' => 'Harusnya Ditolak'],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('tahsin_reports', [
            'student_id' => $santriLangsung->id,
            'level' => 'Harusnya Ditolak',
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
}
