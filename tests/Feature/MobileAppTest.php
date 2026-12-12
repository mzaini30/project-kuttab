<?php

namespace Tests\Feature;

use App\Models\Campus;
use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\ScoreSheetStudent;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Aplikasi mobile guru (/m) — pengisian nilai berorientasi per pertemuan.
 */
class MobileAppTest extends TestCase
{
    use RefreshDatabase;

    private const YEAR = '2026/2027';

    private Campus $campus;

    private Subject $subject;

    private User $tutor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Kahoi']);
        $this->subject = Subject::create(['name' => 'Kisah']);
        $this->tutor = User::factory()->create(['role' => 'tutor']);
    }

    private int $rombelKe = 0;

    private function makeSheet(int $jumlahSantri = 2, ?User $tutor = null): ScoreSheet
    {
        // Kode rombel unik per kampus + tahun ajaran.
        $rombel = Rombel::create([
            'campus_id' => $this->campus->id,
            'academic_year' => self::YEAR,
            'level' => 'Awwal',
            'code' => '1'.chr(65 + $this->rombelKe++),
        ]);

        $sheet = ScoreSheet::create([
            'rombel_id' => $rombel->id,
            'subject_id' => $this->subject->id,
            'tutor_id' => ($tutor ?? $this->tutor)->id,
            'semester' => 1,
            'academic_year' => self::YEAR,
        ]);

        foreach (range(1, $jumlahSantri) as $i) {
            $student = Student::create([
                'campus_id' => $this->campus->id,
                'name' => "Santri {$i}",
                'gender' => 'L',
                'grade_level' => 1,
                'status' => 'active',
            ]);
            $rombel->students()->attach($student->id);
            $sheet->rows()->create(['student_id' => $student->id]);
        }

        return $sheet->refresh();
    }

    // ------------------------------------------------------------------ AUTH

    public function test_tamu_diarahkan_ke_login_mobile_bukan_login_admin(): void
    {
        $this->get('/m')->assertRedirect(route('m.login'));
    }

    public function test_guru_bisa_masuk_lewat_login_mobile(): void
    {
        $this->post(route('m.login'), [
            'email' => $this->tutor->email,
            'password' => 'password',
        ])->assertRedirect(route('m.dashboard'));

        $this->assertAuthenticatedAs($this->tutor);
    }

    public function test_orang_tua_ditolak_masuk_aplikasi_guru(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->post(route('m.login'), [
            'email' => $parent->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_orang_tua_yang_sudah_login_tidak_bisa_membuka_aplikasi_guru(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->actingAs($parent)->get('/m')->assertRedirect(route('m.login'));
    }

    // --------------------------------------------------------------- HALAMAN

    public function test_dashboard_menampilkan_lembar_milik_guru_saja(): void
    {
        $milikSaya = $this->makeSheet();
        $milikOrangLain = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));

        $this->actingAs($this->tutor)
            ->get('/m')
            ->assertSuccessful()
            ->assertSee('Kisah')
            ->assertSee(route('m.sikap', $milikSaya), escape: false)
            ->assertDontSee(route('m.sikap', $milikOrangLain), escape: false);
    }

    public function test_guru_tidak_bisa_membuka_lembar_guru_lain(): void
    {
        $lembarOrangLain = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));

        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $lembarOrangLain))
            ->assertForbidden();
    }

    public function test_seluruh_layar_utama_tampil(): void
    {
        $sheet = $this->makeSheet();

        $this->actingAs($this->tutor);

        foreach ([
            route('m.sikap', $sheet),
            route('m.akademik', [$sheet, 'assignments']),
            route('m.akademik', [$sheet, 'quizzes']),
            route('m.ujian', [$sheet, 'mid']),
            route('m.ujian', [$sheet, 'semester']),
            route('m.rekap', $sheet),
            route('m.santri'),
            route('m.profil'),
        ] as $url) {
            $this->get($url)->assertSuccessful();
        }
    }

    public function test_jenis_penilaian_tidak_dikenal_menghasilkan_404(): void
    {
        $sheet = $this->makeSheet(1);

        $this->actingAs($this->tutor)
            ->get(route('m.akademik', [$sheet, 'entahapa']))
            ->assertNotFound();
    }

    // ---------------------------------------------------------- SIMPAN NILAI

    public function test_menyimpan_nilai_sikap_satu_pertemuan_untuk_sekelas(): void
    {
        $sheet = $this->makeSheet(2);
        [$a, $b] = $sheet->rows;

        $this->actingAs($this->tutor)
            ->post(route('m.sikap.simpan', $sheet), [
                'index' => 2,
                'nilai' => [
                    $a->id => ['d' => 30, 't' => 25, 'a' => 20],
                    $b->id => ['d' => 30, 't' => 30, 'a' => 30],
                ],
            ])
            ->assertRedirect();

        // Nilai masuk di pertemuan ke-3 (indeks 2), bukan menimpa yang lain.
        $this->assertSame(['d' => 30, 't' => 25, 'a' => 20], $a->fresh()->meetingAspects(2));
        $this->assertSame(75.0, $a->fresh()->attitude_average);
        $this->assertSame(90.0, $b->fresh()->attitude_average);
    }

    public function test_mengisi_pertemuan_lain_tidak_menghapus_pertemuan_sebelumnya(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor);

        $this->post(route('m.sikap.simpan', $sheet), [
            'index' => 0,
            'nilai' => [$row->id => ['d' => 30, 't' => 30, 'a' => 30]],
        ]);

        $this->post(route('m.sikap.simpan', $sheet), [
            'index' => 1,
            'nilai' => [$row->id => ['d' => 20, 't' => 20, 'a' => 20]],
        ]);

        $row->refresh();
        $this->assertSame(['d' => 30, 't' => 30, 'a' => 30], $row->meetingAspects(0));
        $this->assertSame(['d' => 20, 't' => 20, 'a' => 20], $row->meetingAspects(1));
        $this->assertSame(75.0, $row->attitude_average);
    }

    public function test_menyimpan_nilai_tugas_dan_ulangan(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor);

        $this->post(route('m.akademik.simpan', [$sheet, 'assignments']), [
            'index' => 0,
            'nilai' => [$row->id => 90],
        ])->assertRedirect();

        $this->post(route('m.akademik.simpan', [$sheet, 'quizzes']), [
            'index' => 1,
            'nilai' => [$row->id => 80],
        ])->assertRedirect();

        $row->refresh();
        $this->assertSame(90.0, $row->scoreAt('assignments', 0));
        $this->assertSame(80.0, $row->scoreAt('quizzes', 1));
        $this->assertSame(90.0, $row->assignment_average);
    }

    public function test_menyimpan_nilai_mid_dan_semester(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor);

        $this->post(route('m.ujian.simpan', [$sheet, 'mid']), ['nilai' => [$row->id => 95]]);
        $this->post(route('m.ujian.simpan', [$sheet, 'semester']), ['nilai' => [$row->id => 93]]);

        $row->refresh();
        $this->assertSame(95.0, $row->mid_score);
        $this->assertSame(93.0, $row->semester_score);
    }

    public function test_nilai_kosong_menghapus_isian_sebelumnya(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();
        $row->update(['mid_score' => 80]);

        $this->actingAs($this->tutor)
            ->post(route('m.ujian.simpan', [$sheet, 'mid']), ['nilai' => [$row->id => null]]);

        $this->assertNull($row->fresh()->mid_score);
    }

    public function test_nilai_sikap_di_luar_pilihan_ditolak(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor)
            ->post(route('m.sikap.simpan', $sheet), [
                'index' => 0,
                'nilai' => [$row->id => ['d' => 27, 't' => 30, 'a' => 30]],
            ])
            ->assertSessionHasErrors('nilai.'.$row->id.'.d');

        $this->assertNull($row->fresh()->attitude_average);
    }

    public function test_nilai_akademik_di_atas_seratus_ditolak(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor)
            ->post(route('m.akademik.simpan', [$sheet, 'assignments']), [
                'index' => 0,
                'nilai' => [$row->id => 120],
            ])
            ->assertSessionHasErrors('nilai.'.$row->id);
    }

    public function test_guru_lain_tidak_bisa_menyimpan_ke_lembar_bukan_miliknya(): void
    {
        $lembarOrangLain = $this->makeSheet(1, User::factory()->create(['role' => 'tutor']));
        $row = $lembarOrangLain->rows->first();

        $this->actingAs($this->tutor)
            ->post(route('m.sikap.simpan', $lembarOrangLain), [
                'index' => 0,
                'nilai' => [$row->id => ['d' => 30, 't' => 30, 'a' => 30]],
            ])
            ->assertForbidden();
    }

    // -------------------------------------------------------- ANTRIAN OFFLINE

    public function test_simpan_lewat_antrian_dibalas_json(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor)
            ->postJson(route('m.sikap.simpan', $sheet), [
                'index' => 0,
                'nilai' => [$row->id => ['d' => 30, 't' => 25, 'a' => 20]],
            ])
            ->assertSuccessful()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['ok', 'pesan']);

        $this->assertSame(75.0, $row->fresh()->attitude_average);
    }

    public function test_pengiriman_ulang_antrian_tidak_menggandakan_nilai(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $muatan = [
            'index' => 1,
            'nilai' => [$row->id => ['d' => 30, 't' => 30, 'a' => 25]],
        ];

        // Antrian bisa mengirim ulang bila balasan sempat hilang di jaringan.
        $this->actingAs($this->tutor)->postJson(route('m.sikap.simpan', $sheet), $muatan);
        $this->actingAs($this->tutor)->postJson(route('m.sikap.simpan', $sheet), $muatan);

        $row->refresh();
        $this->assertSame(['d' => 30, 't' => 30, 'a' => 25], $row->meetingAspects(1));
        // Tetap satu pertemuan, bukan dua.
        $this->assertCount(2, $row->attitude_meetings);
        $this->assertSame([85.0], $row->attitude_meeting_totals);
    }

    public function test_sesi_habis_dibalas_401_agar_antrian_menahan_data(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->postJson(route('m.sikap.simpan', $sheet), [
            'index' => 0,
            'nilai' => [$row->id => ['d' => 30, 't' => 30, 'a' => 30]],
        ])->assertUnauthorized();
    }

    public function test_data_tidak_valid_dibalas_422_agar_antrian_membuangnya(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor)
            ->postJson(route('m.sikap.simpan', $sheet), [
                'index' => 0,
                'nilai' => [$row->id => ['d' => 27, 't' => 30, 'a' => 30]],
            ])
            ->assertStatus(422);
    }

    public function test_formulir_nilai_sikap_mengaktifkan_autosave(): void
    {
        $sheet = $this->makeSheet(1);

        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $sheet))
            ->assertSuccessful()
            ->assertSee('data-autosave', escape: false)
            ->assertSee("dispatchEvent(new Event('autosave'))", escape: false)
            ->assertSee('Auto-save aktif');
    }

    public function test_halaman_nilai_sikap_menampilkan_arahan_harian_mid_dan_semester(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        // Nomor 1–6: Sikap Harian (Kedisiplinan, Ketertiban, Keaktifan).
        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $sheet))
            ->assertSuccessful()
            ->assertSee('Arahan Pengisian Nilai Sikap')
            ->assertSee('Penilaian sikap harian')
            ->assertSee('Penilaian sikap MID semester')
            ->assertSee('Penilaian sikap semester')
            ->assertSee('Pertemuan 1')
            ->assertSee('Keaktifan')
            ->assertDontSee('Kejujuran')
            ->assertSee('Simpan Pertemuan 1');

        // Nomor 7: Sikap MID Semester (Keaktifan diganti Kejujuran).
        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $sheet).'?ke=6')
            ->assertSuccessful()
            ->assertSee('Penilaian Sikap MID Semester')
            ->assertSee('Kejujuran')
            ->assertDontSee('Keaktifan')
            ->assertSee('Simpan Sikap MID Semester');

        // Nomor 8: Sikap Semester (Keaktifan diganti Kejujuran).
        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $sheet).'?ke=7')
            ->assertSuccessful()
            ->assertSee('Penilaian Sikap Semester')
            ->assertSee('Kejujuran')
            ->assertDontSee('Keaktifan')
            ->assertSee('Simpan Sikap Semester');

        // Simpan slot 7 → masuk attitude_mid (D/T/J), slot 8 → masuk attitude_semester (D/T/J).
        $this->actingAs($this->tutor)
            ->postJson(route('m.sikap.simpan', $sheet), [
                'index' => 6,
                'nilai' => [$row->id => ['d' => 30, 't' => 30, 'j' => 25]],
            ])
            ->assertOk()
            ->assertJsonPath('pesan', 'Nilai sikap MID semester tersimpan.');

        $this->actingAs($this->tutor)
            ->postJson(route('m.sikap.simpan', $sheet), [
                'index' => 7,
                'nilai' => [$row->id => ['d' => 30, 't' => 25, 'j' => 30]],
            ])
            ->assertOk()
            ->assertJsonPath('pesan', 'Nilai sikap semester tersimpan.');

        $row->refresh();
        $this->assertSame(['d' => 30, 't' => 30, 'j' => 25], $row->attitude_mid);
        $this->assertSame(['d' => 30, 't' => 25, 'j' => 30], $row->attitude_semester);
        $this->assertSame(85.0, $row->attitude_mid_total);
        $this->assertSame(85.0, $row->attitude_semester_total);
        $this->assertSame(85.0, $row->attitude_average);
        $this->assertSame([], $row->attitude_meeting_totals);
    }

    public function test_sikap_mid_dan_semester_membersihkan_slot_lama_agar_tidak_terhitung_ganda(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        // Simulasi data lama sebelum migrasi slot 7 ke attitude_mid.
        $row->setMeetingAspects(0, ['d' => 30, 't' => 30, 'a' => 30]); // 90
        $row->setMeetingAspects(6, ['d' => 25, 't' => 25, 'a' => 25]); // 75 (lama)
        $row->save();

        // Fallback baca tetap menampilkan nilai lama di ?ke=6.
        $this->assertSame(['d' => 25, 't' => 25, 'j' => 25], $row->fresh()->attitudeSlotAspects(6));

        // Saat disimpan di ?ke=6, berpindah ke attitude_mid dan indeks 6 di attitude_meetings dibersihkan.
        $this->actingAs($this->tutor)
            ->postJson(route('m.sikap.simpan', $sheet), [
                'index' => 6,
                'nilai' => [$row->id => ['d' => 30, 't' => 25, 'j' => 25]], // 80
            ])
            ->assertOk();

        $row->refresh();
        $this->assertSame([90.0], $row->attitude_meeting_totals);
        $this->assertSame(80.0, $row->attitude_mid_total);
        $this->assertSame(85.0, $row->attitude_average);
    }

    public function test_isi_semua_sikap_mode_all_mengubah_seluruh_slot_1_sampai_8_menjadi_30(): void
    {
        $sheet = $this->makeSheet(2);
        [$a, $b] = $sheet->rows;

        // Sebagian nilai sudah terisi selain 30, termasuk data legacy pada indeks 6.
        $a->attitude_meetings = [
            0 => ['d' => 25, 't' => 20, 'a' => 25],
            6 => ['d' => 20, 't' => 20, 'a' => 20],
        ];
        $a->attitude_semester = ['d' => 25, 't' => 25, 'j' => 20];
        $a->save();

        $this->actingAs($this->tutor)
            ->post(route('m.sikap.isi-semua', $sheet), [
                'mode' => 'all',
                'index' => 0,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        foreach ([$a->fresh(), $b->fresh()] as $row) {
            for ($i = 0; $i < 6; $i++) {
                $this->assertSame(['d' => 30, 't' => 30, 'a' => 30], $row->attitudeSlotAspects($i));
            }
            $this->assertSame(['d' => 30, 't' => 30, 'j' => 30], $row->attitudeSlotAspects(6));
            $this->assertSame(['d' => 30, 't' => 30, 'j' => 30], $row->attitudeSlotAspects(7));
            $this->assertCount(6, $row->attitude_meetings);
            $this->assertSame(90.0, $row->attitude_average);
        }
    }

    public function test_isi_semua_sikap_mode_empty_only_hanya_mengisi_yang_kosong_dan_menjaga_isian_aktif(): void
    {
        $sheet = $this->makeSheet(2);
        [$a, $b] = $sheet->rows;

        // Santri A sudah terisi sebagian di pertemuan 2 (indeks 1) dan MID (indeks 6).
        $a->setAttitudeSlotAspects(1, ['d' => 25, 't' => 20]);
        $a->setAttitudeSlotAspects(6, ['j' => 25]);
        $a->save();

        // Guru baru mengetuk 25 untuk Santri B di slot aktif (?ke=0) lalu pilih "isi yang kosong saja".
        $this->actingAs($this->tutor)
            ->post(route('m.sikap.isi-semua', $sheet), [
                'mode' => 'empty_only',
                'index' => 0,
                'nilai' => [
                    $a->id => ['d' => '', 't' => '', 'a' => ''],
                    $b->id => ['d' => '25', 't' => '', 'a' => ''],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $a->refresh();
        $b->refresh();

        $this->assertSame(['d' => 30, 't' => 30, 'a' => 30], $a->attitudeSlotAspects(0));
        $this->assertSame(['d' => 25, 't' => 20, 'a' => 30], $a->attitudeSlotAspects(1));
        for ($i = 2; $i < 6; $i++) {
            $this->assertSame(['d' => 30, 't' => 30, 'a' => 30], $a->attitudeSlotAspects($i));
        }
        $this->assertSame(['d' => 30, 't' => 30, 'j' => 25], $a->attitudeSlotAspects(6));
        $this->assertSame(['d' => 30, 't' => 30, 'j' => 30], $a->attitudeSlotAspects(7));

        // Isian aktif Santri B (d=25) tetap terjaga, lainnya terisi 30.
        $this->assertSame(['d' => 25, 't' => 30, 'a' => 30], $b->attitudeSlotAspects(0));
        for ($i = 1; $i < 6; $i++) {
            $this->assertSame(['d' => 30, 't' => 30, 'a' => 30], $b->attitudeSlotAspects($i));
        }
        $this->assertSame(['d' => 30, 't' => 30, 'j' => 30], $b->attitudeSlotAspects(6));
        $this->assertSame(['d' => 30, 't' => 30, 'j' => 30], $b->attitudeSlotAspects(7));
    }

    public function test_halaman_sikap_menampilkan_tombol_semua_30_dan_menolak_guru_lain(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();
        $row->setAttitudeSlotAspects(1, ['d' => 25, 't' => 30]);
        $row->save();

        // Slot lain (indeks 1..7) untuk 1 santri = 7*3 = 21 aspek: 2 terisi (1 bukan 30), 19 kosong.
        $this->actingAs($this->tutor)
            ->get(route('m.sikap', $sheet).'?ke=0')
            ->assertSuccessful()
            ->assertSee('Semua 30 (1–8)')
            ->assertSee(route('m.sikap.isi-semua', $sheet), escape: false)
            ->assertSee('otherFilled: 2', escape: false)
            ->assertSee('otherNon30: 1', escape: false)
            ->assertSee('otherEmpty: 19', escape: false);

        $guruLain = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($guruLain)
            ->post(route('m.sikap.isi-semua', $sheet), ['mode' => 'all'])
            ->assertForbidden();
    }

    public function test_nilai_tugas_ulangan_mid_dan_semester_menerima_desimal_koma_dan_titik(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor);

        foreach ([
            route('m.akademik', [$sheet, 'assignments']),
            route('m.akademik', [$sheet, 'quizzes']),
            route('m.ujian', [$sheet, 'mid']),
            route('m.ujian', [$sheet, 'semester']),
        ] as $url) {
            $this->get($url)
                ->assertSuccessful()
                ->assertSee('inputmode="decimal"', escape: false)
                ->assertSee('data-nav-nilai="decimal"', escape: false);
        }

        // Koma untuk Tugas Harian & MID; titik untuk Ulangan Harian & Semester.
        $this->post(route('m.akademik.simpan', [$sheet, 'assignments']), [
            'index' => 0,
            'nilai' => [$row->id => '85,5'],
        ])->assertRedirect();

        $this->post(route('m.akademik.simpan', [$sheet, 'quizzes']), [
            'index' => 0,
            'nilai' => [$row->id => '90.25'],
        ])->assertRedirect();

        $this->post(route('m.ujian.simpan', [$sheet, 'mid']), [
            'nilai' => [$row->id => '88,5'],
        ])->assertRedirect();

        $this->post(route('m.ujian.simpan', [$sheet, 'semester']), [
            'nilai' => [$row->id => '92.75'],
        ])->assertRedirect();

        $row->refresh();
        $this->assertEquals(85.5, $row->scoreAt('assignments', 0));
        $this->assertEquals(90.25, $row->scoreAt('quizzes', 0));
        $this->assertEquals(88.5, $row->mid_score);
        $this->assertEquals(92.75, $row->semester_score);

        // Nilai desimal tampil utuh saat halaman dibuka kembali (tidak terpotong jadi integer).
        $this->get(route('m.akademik', [$sheet, 'assignments']))->assertSee('value="85.5"', escape: false);
        $this->get(route('m.akademik', [$sheet, 'quizzes']))->assertSee('value="90.25"', escape: false);
        $this->get(route('m.ujian', [$sheet, 'mid']))->assertSee('value="88.5"', escape: false);
        $this->get(route('m.ujian', [$sheet, 'semester']))->assertSee('value="92.75"', escape: false);
    }

    public function test_formulir_nilai_ditandai_untuk_antrian(): void
    {
        $sheet = $this->makeSheet(1);

        $this->actingAs($this->tutor);

        foreach ([
            route('m.sikap', $sheet),
            route('m.akademik', [$sheet, 'assignments']),
            route('m.ujian', [$sheet, 'mid']),
        ] as $url) {
            $this->get($url)->assertSee('data-antrian', escape: false);
        }
    }

    public function test_input_nilai_nak_akademik_ujian_pakai_tel_dan_mendukung_koma(): void
    {
        $sheet = $this->makeSheet(2);
        $row = $sheet->rows->first();

        $this->actingAs($this->tutor);

        foreach ([
            route('m.nak', $sheet),
            route('m.akademik', [$sheet, 'assignments']),
            route('m.ujian', [$sheet, 'mid']),
        ] as $url) {
            $this->get($url)
                ->assertSuccessful()
                ->assertSee('type="tel"', escape: false)
                ->assertSee('data-nav-nilai=', escape: false)
                ->assertDontSee('type="number"', escape: false);
        }

        $this->post(route('m.nak.simpan', $sheet), [
            'remidi' => [$row->id => '85,5'],
        ])->assertRedirect();

        $this->assertEquals(85.5, (float) $row->fresh()->academic_override);
    }

    public function test_remidi_lebih_kecil_dari_nak_memunculkan_warning_dan_dipakai_untuk_nilai_rapot(): void
    {
        $sheet = $this->makeSheet(1);
        $row = $sheet->rows->first();

        // Sikap = 90 (bobot 55%), NAK = 80 (NTH=80, NUH=80, MID=80, Smt=80; bobot 45%)
        $row->setMeetingAspects(0, ['d' => 30, 't' => 30, 'a' => 30]);
        $row->setScoreAt('assignments', 0, 80);
        $row->setScoreAt('quizzes', 0, 80);
        $row->mid_score = 80;
        $row->semester_score = 80;
        $row->save();

        // Simpan Remidi = 70 (< NAK 80) → muncul flash warning.
        $this->actingAs($this->tutor)
            ->post(route('m.nak.simpan', $sheet), [
                'remidi' => [$row->id => '70'],
            ])
            ->assertRedirect()
            ->assertSessionHas('warning');

        $row->refresh();
        $row->setRelation('scoreSheet', $sheet);

        // Nilai Rapot memakai Remidi (70), bukan NAK (80): 90*55% + 70*45% = 49.5 + 31.5 = 81.0
        $this->assertSame(80.0, $row->academic_computed);
        $this->assertSame(70.0, $row->academic_final);
        $this->assertSame(81.0, $row->report_score);

        // Halaman NAK menampilkan peringatan untuk santri tersebut & skrip auto-save.
        $this->actingAs($this->tutor)
            ->get(route('m.nak', $sheet))
            ->assertSuccessful()
            ->assertSee('nilai Remidi lebih kecil dari NAK')
            ->assertSee('Auto-save aktif');

        // Auto-save via JSON juga menyimpan & menyertakan pesan peringatan bila < NAK.
        $this->actingAs($this->tutor)
            ->postJson(route('m.nak.simpan', $sheet), [
                'remidi' => [$row->id => '72,5'],
            ])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonPath('pesan', 'Nilai remidi tersimpan (peringatan: 1 santri di bawah NAK).');

        $this->assertEquals(72.5, (float) $row->fresh()->academic_override);
    }

    // ------------------------------------------------------------------- PWA

    public function test_berkas_pwa_tersedia(): void
    {
        foreach (['/manifest.webmanifest', '/sw.js', '/offline.html', '/icon-192.png', '/icon-512.png'] as $path) {
            $this->assertFileExists(public_path(ltrim($path, '/')), "Berkas PWA hilang: {$path}");
        }

        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/m', $manifest['start_url']);
        $this->assertContains('maskable', array_column($manifest['icons'], 'purpose'));
    }
}
