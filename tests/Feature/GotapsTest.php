<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Campus;
use App\Models\FosterContribution;
use App\Models\FosterGuardian;
use App\Models\FosterSponsorship;
use App\Models\Student;
use App\Models\User;
use App\Services\FosterReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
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
}
