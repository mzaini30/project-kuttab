<?php

namespace Tests\Feature;

use App\Filament\Widgets\PengumumanTerbaru;
use App\Models\Announcement;
use App\Models\Campus;
use App\Models\FosterContribution;
use App\Models\FosterGuardian;
use App\Models\FosterSponsorship;
use App\Models\Role;
use App\Models\Student;
use App\Models\User;
use App\Services\FosterReminderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GotapsTest extends TestCase
{
    use RefreshDatabase;

    private Student $santri;

    private FosterGuardian $waliAsuh;

    protected function setUp(): void
    {
        parent::setUp();

        $campus = Campus::create(['name' => 'Kampus Kahoi']);

        $this->santri = Student::create([
            'campus_id' => $campus->id,
            'name' => 'Abdullah',
            'gender' => 'L',
            'grade_level' => 1,
            'status' => 'active',
        ]);

        $this->waliAsuh = FosterGuardian::create([
            'code' => 'WA-0001',
            'name' => 'Ustadz Donatur',
            'phone' => '081234567890',
            'type' => 'individu',
            'status' => 'aktif',
        ]);
    }

    private function sponsor(array $overrides = []): FosterSponsorship
    {
        return FosterSponsorship::create(array_merge([
            'foster_guardian_id' => $this->waliAsuh->id,
            'student_id' => $this->santri->id,
            'amount' => 300_000,
            'cycle' => 'bulanan',
            'due_day' => 10,
            'start_date' => '2026-01-01',
            'status' => 'aktif',
        ], $overrides));
    }

    private function reminders(): FosterReminderService
    {
        return app(FosterReminderService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_kunci_periode_mengikuti_siklus(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        $this->assertSame('2026-08', $this->sponsor(['cycle' => 'bulanan'])->periodFor());
        $this->assertSame('2026-S1', $this->sponsor(['cycle' => 'semester'])->periodFor());
        $this->assertSame('2026', $this->sponsor(['cycle' => 'tahunan'])->periodFor());
        $this->assertSame('insidental', $this->sponsor(['cycle' => 'insidental'])->periodFor());

        // Januari–Juni masuk semester genap.
        Carbon::setTestNow(Carbon::create(2026, 3, 8));
        $this->assertSame('2026-S2', $this->sponsor(['cycle' => 'semester'])->periodFor());
    }

    public function test_siklus_insidental_tidak_punya_jatuh_tempo(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        $this->assertNull($this->sponsor(['cycle' => 'insidental'])->dueDateFor());
        $this->assertSame('2026-08-10', $this->sponsor()->dueDateFor()->toDateString());
    }

    public function test_setoran_periode_berjalan_menutup_tagihan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        $sponsorship = $this->sponsor();

        $this->assertSame(300_000, $sponsorship->outstandingInPeriod());

        FosterContribution::create([
            'foster_sponsorship_id' => $sponsorship->id,
            'period' => '2026-08',
            'amount' => 300_000,
            'paid_at' => '2026-08-05',
            'method' => 'transfer',
        ]);

        $this->assertSame(0, $sponsorship->fresh()->outstandingInPeriod());
    }

    public function test_setoran_periode_lain_tidak_menutup_periode_berjalan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        $sponsorship = $this->sponsor();

        FosterContribution::create([
            'foster_sponsorship_id' => $sponsorship->id,
            'period' => '2026-07',
            'amount' => 300_000,
            'paid_at' => '2026-07-05',
            'method' => 'transfer',
        ]);

        $this->assertSame(300_000, $sponsorship->fresh()->outstandingInPeriod());
    }

    /**
     * Jadwalnya harus persis sama dengan reminder tagihan SPP:
     * H-3, hari-H, lalu tiap 3 hari selama menunggak.
     *
     * @dataProvider jadwalReminder
     */
    public function test_jadwal_reminder(string $hariIni, bool $harusKirim): void
    {
        Carbon::setTestNow(Carbon::parse($hariIni));

        $sponsorship = $this->sponsor();

        $this->assertSame($harusKirim, $this->reminders()->isOnScheduleToday($sponsorship));
    }

    public static function jadwalReminder(): array
    {
        // Jatuh tempo 10 Agustus 2026.
        return [
            'H-7 tidak dikirim' => ['2026-08-03', false],
            'H-4 tidak dikirim' => ['2026-08-06', false],
            'H-3 dikirim' => ['2026-08-07', true],
            'H-1 tidak dikirim' => ['2026-08-09', false],
            'hari-H dikirim' => ['2026-08-10', true],
            'H+1 tidak dikirim' => ['2026-08-11', false],
            'H+3 dikirim' => ['2026-08-13', true],
            'H+4 tidak dikirim' => ['2026-08-14', false],
            'H+6 dikirim' => ['2026-08-16', true],
        ];
    }

    public function test_yang_sudah_lunas_tidak_masuk_jadwal(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 10));

        $sponsorship = $this->sponsor();
        $this->assertTrue($this->reminders()->isOnScheduleToday($sponsorship));

        FosterContribution::create([
            'foster_sponsorship_id' => $sponsorship->id,
            'period' => '2026-08',
            'amount' => 300_000,
            'paid_at' => '2026-08-09',
            'method' => 'transfer',
        ]);

        $this->assertFalse($this->reminders()->isOnScheduleToday($sponsorship->fresh()));
        $this->assertEmpty($this->reminders()->outstandingSponsorshipIds());
    }

    public function test_siklus_insidental_dilewati_penjadwalan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 10));

        $this->sponsor(['cycle' => 'insidental']);

        $this->assertTrue($this->reminders()->dueForScheduledReminder()->isEmpty());
    }

    public function test_command_mengirim_wa_dan_mencatat_jejaknya(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 10, 9));

        config([
            'watzap.api_key' => 'kunci-uji',
            'watzap.number_key' => 'nomor-uji',
        ]);

        Http::fake(['*' => Http::response(['status' => 200], 200)]);

        $sponsorship = $this->sponsor();

        $this->artisan('gotaps:send-reminders')->assertSuccessful();

        Http::assertSent(function ($request): bool {
            // Nomor 08xx harus dinormalkan ke format 62xx yang diminta Watzap.
            return $request['phone_no'] === '6281234567890'
                && str_contains($request['message'], 'Abdullah')
                && str_contains($request['message'], 'Agustus 2026');
        });

        $sponsorship->refresh();
        $this->assertSame(1, $sponsorship->reminder_count);
        $this->assertTrue($sponsorship->last_reminder_at->isToday());
    }

    public function test_reminder_tidak_dikirim_dua_kali_di_hari_yang_sama(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 10, 9));

        $this->sponsor(['last_reminder_at' => now()]);

        $this->assertTrue($this->reminders()->dueForScheduledReminder()->isEmpty());
    }

    public function test_wali_asuh_tanpa_nomor_wa_tidak_dikirimi(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 10));

        $this->waliAsuh->update(['phone' => null]);

        $hasil = $this->reminders()->remind($this->sponsor()->fresh());

        $this->assertSame(['sent' => 0, 'failed' => 0, 'phones' => 0], $hasil);
    }

    public function test_menghapus_wali_asuh_ikut_menghapus_ikatan_dan_setorannya(): void
    {
        $sponsorship = $this->sponsor();

        FosterContribution::create([
            'foster_sponsorship_id' => $sponsorship->id,
            'period' => '2026-08',
            'amount' => 300_000,
            'paid_at' => '2026-08-05',
            'method' => 'transfer',
        ]);

        $this->waliAsuh->delete();

        $this->assertSame(0, FosterSponsorship::count());
        $this->assertSame(0, FosterContribution::count());
    }

    public function test_halaman_reminder_menampilkan_tunggakan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        $this->sponsor();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get('/admin/reminder-wali-asuh')
            ->assertSuccessful()
            ->assertSee('Ustadz Donatur')
            ->assertSee('Abdullah');
    }

    public function test_scope_pengumuman_aktif(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        Announcement::create(['title' => 'Tayang', 'body' => 'isi', 'published_at' => now()->subDay()]);
        Announcement::create(['title' => 'Draf', 'body' => 'isi', 'published_at' => null]);
        Announcement::create(['title' => 'Kedaluwarsa', 'body' => 'isi', 'published_at' => now()->subMonth(), 'expires_at' => now()->subDay()]);
        Announcement::create(['title' => 'Terjadwal', 'body' => 'isi', 'published_at' => now()->addDay()]);

        $this->assertSame(['Tayang'], Announcement::active()->pluck('title')->all());
    }

    public function test_pengumuman_disaring_per_sasaran(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 8, 8));

        Announcement::create(['title' => 'Untuk semua', 'body' => 'isi', 'audience' => 'semua', 'published_at' => now()]);
        Announcement::create(['title' => 'Untuk guru', 'body' => 'isi', 'audience' => 'guru', 'published_at' => now()]);
        Announcement::create(['title' => 'Untuk ortu', 'body' => 'isi', 'audience' => 'ortu', 'published_at' => now()]);

        $judul = Announcement::active()->forAudience('ortu')->pluck('title')->all();

        $this->assertEqualsCanonicalizing(['Untuk semua', 'Untuk ortu'], $judul);
    }

    // ------------------------------- PENGUMUMAN DI DASHBOARD TIAP PERAN

    private function tigaPengumuman(): void
    {
        Announcement::create(['title' => 'Untuk semua', 'body' => 'isi', 'audience' => 'semua', 'published_at' => now()]);
        Announcement::create(['title' => 'Untuk guru', 'body' => 'isi', 'audience' => 'guru', 'published_at' => now()]);
        Announcement::create(['title' => 'Untuk ortu', 'body' => 'isi', 'audience' => 'ortu', 'published_at' => now()]);
    }

    /**
     * @return array<int, string>
     */
    private function pengumumanTerbacaOleh(User $user): array
    {
        $this->actingAs($user);

        $method = new \ReflectionMethod(PengumumanTerbaru::class, 'bacaan');
        $method->setAccessible(true);

        return $method->invoke(null)->pluck('title')->all();
    }

    /**
     * Inti permintaan pengelola: pengumuman bersasaran "Semua" harus sampai ke
     * dashboard peran mana pun yang sedang login, bukan cuma panel admin.
     */
    public function test_pengumuman_bersasaran_semua_sampai_ke_semua_peran(): void
    {
        $this->tigaPengumuman();

        foreach (['tutor', 'parent', 'super_admin'] as $peran) {
            $this->assertContains(
                'Untuk semua',
                $this->pengumumanTerbacaOleh(User::factory()->create(['role' => $peran])),
                "Peran {$peran} tidak menerima pengumuman bersasaran Semua."
            );
        }
    }

    public function test_pengumuman_bersasaran_khusus_hanya_sampai_ke_pembacanya(): void
    {
        $this->tigaPengumuman();

        $this->assertEqualsCanonicalizing(
            ['Untuk semua', 'Untuk guru'],
            $this->pengumumanTerbacaOleh(User::factory()->create(['role' => 'tutor']))
        );

        $this->assertEqualsCanonicalizing(
            ['Untuk semua', 'Untuk ortu'],
            $this->pengumumanTerbacaOleh(User::factory()->create(['role' => 'parent']))
        );
    }

    /**
     * Pengelola yang menerbitkan pengumuman perlu melihat seluruhnya, termasuk
     * yang bersasaran khusus, untuk memastikan isinya benar sebelum tayang.
     */
    public function test_pengelola_panel_admin_melihat_seluruh_pengumuman(): void
    {
        $this->tigaPengumuman();

        $this->assertCount(
            3,
            $this->pengumumanTerbacaOleh(User::factory()->create(['role' => 'super_admin']))
        );
    }

    /**
     * Peran tambahan yang dititipkan ke Portal Guru lewat Hak Akses ikut
     * diperlakukan sebagai pembaca "guru", tanpa perlu didaftarkan lagi.
     */
    public function test_peran_tambahan_di_portal_guru_ikut_menerima_sasaran_guru(): void
    {
        $this->tigaPengumuman();
        Role::create(['key' => 'guru_tamu', 'name' => 'Guru Tamu', 'panel' => 'guru']);

        $this->assertEqualsCanonicalizing(
            ['Untuk semua', 'Untuk guru'],
            $this->pengumumanTerbacaOleh(User::factory()->create(['role' => 'guru_tamu']))
        );
    }

    /**
     * Uji ujung-ke-ujung: widgetnya benar-benar dirender dan barisnya terlihat,
     * bukan cuma kuerinya yang benar. Inilah yang dilihat pengguna di layar.
     */
    public function test_widget_pengumuman_merender_baris_yang_benar_bagi_guru(): void
    {
        $this->tigaPengumuman();

        Livewire::actingAs(User::factory()->create(['role' => 'tutor']))
            ->test(PengumumanTerbaru::class)
            ->assertCanSeeTableRecords(Announcement::whereIn('audience', ['semua', 'guru'])->get())
            ->assertCanNotSeeTableRecords(Announcement::where('audience', 'ortu')->get());
    }

    // ------------------------------------- ISI PENGUMUMAN BISA DIBACA

    /**
     * Keluhan pengelola: judulnya terlihat tapi isinya tidak, sehingga peran
     * lain tak punya cara membaca pengumuman sama sekali.
     */
    public function test_isi_pengumuman_bisa_dibuka_dari_dashboard_guru(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Libur Idul Adha',
            'body' => '<p>Kegiatan belajar diliburkan tanggal <strong>10 Juni</strong>.</p>',
            'audience' => 'semua',
            'published_at' => now(),
        ]);

        Livewire::actingAs(User::factory()->create(['role' => 'tutor']))
            ->test(PengumumanTerbaru::class)
            ->callTableAction('baca', $pengumuman)
            ->assertSuccessful();

        $this->assertStringContainsString('10 Juni', (string) $pengumuman->bodyHtml());
    }

    public function test_cuplikan_isi_tampil_di_daftar_sebagai_teks_polos(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Rapat',
            'body' => '<p>Rapat wali santri <strong>Sabtu</strong> pukul 08.00.</p>',
            'published_at' => now(),
        ]);

        $cuplikan = $pengumuman->excerpt();

        $this->assertSame('Rapat wali santri Sabtu pukul 08.00.', $cuplikan);
        $this->assertStringNotContainsString('<', $cuplikan);
    }

    /**
     * Isi pengumuman kini dirender sebagai HTML ke hampir seluruh pengguna,
     * jadi penyaringnya harus menahan skrip walau kolomnya diisi langsung ke
     * basis data tanpa lewat RichEditor.
     */
    public function test_isi_pengumuman_disanitasi_sebelum_dirender(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Uji',
            'body' => '<p onclick="jahat()">Halo</p>'
                .'<script>alert(1)</script>'
                .'<img src="x" onerror="jahat()">'
                .'<a href="javascript:jahat()">tautan jahat</a>'
                .'<a href="https://kuttab.test">tautan wajar</a>',
            'published_at' => now(),
        ]);

        $html = (string) $pengumuman->bodyHtml();

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('<img', $html);

        // Pemformatan yang wajar tetap utuh, begitu pula tautan yang aman.
        $this->assertStringContainsString('Halo', $html);
        $this->assertStringContainsString('https://kuttab.test', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    /**
     * strip_tags() membuang tagnya saja, sehingga isi <script> tersisa sebagai
     * teks biasa dan ikut terbaca pengguna. Ketahuan saat keluarannya dilihat,
     * bukan dari tes yang lebih dulu ada.
     */
    public function test_isi_script_tidak_menyisakan_teks_di_layar(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Uji',
            'body' => '<p>Halo</p><script>alert(1)</script><style>.a{color:red}</style>',
            'published_at' => now(),
        ]);

        $this->assertStringNotContainsString('alert(1)', (string) $pengumuman->bodyHtml());
        $this->assertStringNotContainsString('color:red', (string) $pengumuman->bodyHtml());
        $this->assertStringNotContainsString('alert(1)', $pengumuman->excerpt());
    }

    /**
     * Antar-blok harus tetap berjarak. Tanpa ini akhir satu paragraf dempet
     * dengan awal paragraf berikutnya: "…10 JuniSantri kembali masuk…".
     */
    public function test_cuplikan_tidak_mendempetkan_antar_blok(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Uji',
            'body' => '<h3>Pemberitahuan</h3><p>Libur <em>10 Juni</em>.</p><ul><li>Masuk 13 Juni</li></ul>',
            'published_at' => now(),
        ]);

        $this->assertSame(
            'Pemberitahuan Libur 10 Juni. Masuk 13 Juni',
            $pengumuman->excerpt()
        );
    }

    public function test_huruf_beraksen_tidak_rusak_saat_disanitasi(): void
    {
        $pengumuman = Announcement::create([
            'title' => 'Uji',
            'body' => '<p>Kegiatan diundur — mohon perhatiannya, jazākumullāh.</p>',
            'published_at' => now(),
        ]);

        $this->assertStringContainsString('jazākumullāh', (string) $pengumuman->bodyHtml());
        $this->assertStringContainsString('—', (string) $pengumuman->bodyHtml());
    }

    /**
     * Widget harus benar-benar terpasang di kedua portal — penyaringan yang
     * benar tidak ada gunanya bila widgetnya tidak pernah dirender di sana.
     */
    public function test_widget_pengumuman_terpasang_di_portal_guru_dan_ortu(): void
    {
        foreach (['guru', 'ortu'] as $panel) {
            $this->assertContains(
                PengumumanTerbaru::class,
                Filament::getPanel($panel)->getWidgets(),
                "Widget Pengumuman belum terpasang di panel {$panel}."
            );
        }
    }
}
