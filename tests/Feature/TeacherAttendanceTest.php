<?php

namespace Tests\Feature;

use App\Filament\Resources\TeacherAttendanceResource;
use App\Filament\Resources\TeacherAttendanceResource\Pages\EditTeacherAttendance;
use App\Filament\Resources\TeacherAttendanceResource\RelationManagers\DaysRelationManager;
use App\Models\TeacherAttendanceDay;
use App\Models\TeacherAttendancePeriod;
use App\Models\User;
use App\Services\TeacherAttendanceRecap;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Jurnal Kehadiran Asatidzah — siklus 26 s.d. 25, pengisian harian, rekap,
 * dan cetakannya.
 */
class TeacherAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::factory()->create(['role' => 'tutor']);
    }

    private function makePeriod(string $anyDate = '2026-08-01'): TeacherAttendancePeriod
    {
        return TeacherAttendancePeriod::forDate($this->guru, Carbon::parse($anyDate));
    }

    // ---------------------------------------------------------------- SIKLUS

    public function test_siklus_berjalan_dari_tanggal_26_sampai_25(): void
    {
        // Tanggal 1–25 masih milik siklus yang dimulai bulan sebelumnya.
        [$start, $end] = TeacherAttendancePeriod::boundsFor(Carbon::parse('2026-08-01'));
        $this->assertSame('2026-07-26', $start->toDateString());
        $this->assertSame('2026-08-25', $end->toDateString());

        [$start, $end] = TeacherAttendancePeriod::boundsFor(Carbon::parse('2026-08-25'));
        $this->assertSame('2026-07-26', $start->toDateString());
        $this->assertSame('2026-08-25', $end->toDateString());

        // Tanggal 26 sudah masuk siklus berikutnya.
        [$start, $end] = TeacherAttendancePeriod::boundsFor(Carbon::parse('2026-08-26'));
        $this->assertSame('2026-08-26', $start->toDateString());
        $this->assertSame('2026-09-25', $end->toDateString());
    }

    public function test_siklus_melewati_pergantian_tahun(): void
    {
        [$start, $end] = TeacherAttendancePeriod::boundsFor(Carbon::parse('2027-01-10'));

        $this->assertSame('2026-12-26', $start->toDateString());
        $this->assertSame('2027-01-25', $end->toDateString());
    }

    public function test_periode_dibuat_sekali_saja_untuk_siklus_yang_sama(): void
    {
        $a = $this->makePeriod('2026-08-01');
        $b = $this->makePeriod('2026-08-20');

        $this->assertTrue($a->is($b));
        $this->assertSame(1, TeacherAttendancePeriod::count());
    }

    public function test_judul_periode_mengikuti_kop_berkas(): void
    {
        $period = $this->makePeriod('2026-08-01');

        $this->assertSame('26 Juli – 25 Agustus', $period->range_label);
        $this->assertSame('26 Juli – 25 Agustus 2026', $period->title);
    }

    // ----------------------------------------------------------------- REKAP

    public function test_rekap_dihitung_dari_baris_harian(): void
    {
        $period = $this->makePeriod();

        $period->days()->create([
            'worked_on' => '2026-07-27',
            'status' => 'hadir',
            'is_late' => true,
            'activities' => ['mapel_1', 'piket_datang'],
        ]);
        $period->days()->create([
            'worked_on' => '2026-07-28',
            'status' => 'sakit',
        ]);
        $period->days()->create([
            'worked_on' => '2026-07-29',
            'status' => 'hadir',
            'activities' => ['mapel_1', 'hadir_rapat'],
        ]);

        $recap = $period->refresh()->recap();

        $this->assertSame(1, $recap['izin_sakit']);
        $this->assertSame(1, $recap['terlambat']);
        $this->assertSame(2, $recap['hadir']);
        $this->assertSame(2, $recap['activities']['mapel_1']);
        $this->assertSame(1, $recap['activities']['piket_datang']);
        $this->assertSame(1, $recap['activities']['hadir_rapat']);
        $this->assertSame(0, $recap['activities']['juziyah']);
    }

    public function test_terlambat_tetap_terhitung_hadir(): void
    {
        $period = $this->makePeriod();
        $period->days()->create(['worked_on' => '2026-07-27', 'status' => 'hadir', 'is_late' => true]);

        $recap = $period->refresh()->recap();

        // Dua baris rekap berbeda pada berkas asli — jangan sampai saling makan.
        $this->assertSame(1, $recap['terlambat']);
        $this->assertSame(1, $recap['hadir']);
        $this->assertSame(0, $recap['izin_sakit']);
    }

    // ------------------------------------------------------------ PWA GURU

    public function test_guru_bisa_membuka_layar_kehadiran(): void
    {
        $this->actingAs($this->guru)
            ->get(route('m.kehadiran'))
            ->assertSuccessful()
            ->assertSee('Kehadiran Saya')
            ->assertSee('Tahsin/Tahfidz');
    }

    public function test_menyimpan_kehadiran_membuat_periode_sendiri(): void
    {
        $this->assertSame(0, TeacherAttendancePeriod::count());

        $this->actingAs($this->guru)
            ->post(route('m.kehadiran.simpan'), [
                'tanggal' => '2026-08-03',
                'status' => 'hadir',
                'tiba' => '07:15',
                'pulang' => '15:30',
                'terlambat' => 1,
                'kegiatan' => ['mapel_1', 'piket_pulang'],
                'keterangan' => 'Menggantikan kelas Tsaani',
            ])
            ->assertRedirect();

        $period = TeacherAttendancePeriod::firstOrFail();
        $this->assertSame($this->guru->id, $period->user_id);
        $this->assertSame('2026-07-26', $period->period_start->toDateString());

        $day = $period->days()->firstOrFail();
        $this->assertSame('hadir', $day->status);
        $this->assertTrue($day->is_late);
        $this->assertSame(['mapel_1', 'piket_pulang'], $day->activities);
        $this->assertSame('Menggantikan kelas Tsaani', $day->notes);
        $this->assertSame('07:15 – 15:30', $day->time_label);
    }

    public function test_kiriman_ulang_memperbarui_hari_yang_sama(): void
    {
        $kirim = fn (array $extra) => $this->actingAs($this->guru)
            ->post(route('m.kehadiran.simpan'), $extra + [
                'tanggal' => '2026-08-03',
                'status' => 'hadir',
            ]);

        $kirim(['kegiatan' => ['mapel_1']])->assertRedirect();
        $kirim(['kegiatan' => ['mapel_1', 'juziyah']])->assertRedirect();

        $period = TeacherAttendancePeriod::firstOrFail();

        // Antrian luring bisa mengirim ulang; hari yang sama tidak menggandakan.
        $this->assertSame(1, $period->days()->count());
        $this->assertSame(['mapel_1', 'juziyah'], $period->days()->first()->activities);
    }

    public function test_tanggal_masa_depan_dijepit_ke_hari_ini(): void
    {
        $besok = now()->addDay()->toDateString();

        $this->actingAs($this->guru)
            ->get(route('m.kehadiran').'?tanggal='.$besok)
            ->assertSuccessful()
            ->assertSee(now()->translatedFormat('l, d F Y'));
    }

    public function test_kegiatan_asing_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('m.kehadiran.simpan'), [
                'tanggal' => '2026-08-03',
                'status' => 'hadir',
                'kegiatan' => ['ngarang'],
            ])
            ->assertSessionHasErrors('kegiatan.0');
    }

    public function test_status_asing_ditolak(): void
    {
        $this->actingAs($this->guru)
            ->post(route('m.kehadiran.simpan'), [
                'tanggal' => '2026-08-03',
                'status' => 'bolos',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_guru_hanya_menyimpan_ke_jurnalnya_sendiri(): void
    {
        $lain = User::factory()->create(['role' => 'tutor']);

        $this->actingAs($this->guru)->post(route('m.kehadiran.simpan'), [
            'tanggal' => '2026-08-03',
            'status' => 'hadir',
        ]);

        // Periode terikat pada akun yang login, bukan parameter kiriman.
        $this->assertSame(1, TeacherAttendancePeriod::where('user_id', $this->guru->id)->count());
        $this->assertSame(0, TeacherAttendancePeriod::where('user_id', $lain->id)->count());
    }

    // -------------------------------------------------------------- FILAMENT

    public function test_guru_hanya_melihat_jurnal_kehadirannya_sendiri(): void
    {
        $milikSaya = $this->makePeriod();
        $lain = TeacherAttendancePeriod::forDate(
            User::factory()->create(['role' => 'tutor']),
            Carbon::parse('2026-08-01')
        );

        $this->actingAs($this->guru);

        $terlihat = TeacherAttendanceResource::getEloquentQuery()->pluck('id');

        $this->assertTrue($terlihat->contains($milikSaya->id));
        $this->assertFalse($terlihat->contains($lain->id));
    }

    public function test_menyiapkan_hari_kerja_melewati_akhir_pekan(): void
    {
        $period = $this->makePeriod();
        // 27 Juli 2026 jatuh pada Senin; sudah ada, tidak boleh diganggu.
        $period->days()->create(['worked_on' => '2026-07-27', 'notes' => 'Sudah diisi']);

        Livewire::actingAs($this->guru)
            ->test(DaysRelationManager::class, [
                'ownerRecord' => $period,
                'pageClass' => EditTeacherAttendance::class,
            ])
            ->callTableAction('siapkanHariKerja');

        $days = $period->refresh()->days;

        $this->assertGreaterThan(15, $days->count());
        $this->assertTrue($days->every(fn (TeacherAttendanceDay $day): bool => $day->worked_on->isWeekday()));
        $this->assertSame('Sudah diisi', $days->firstWhere('worked_on.year', 2026)->notes);

        // Seluruh baris berada di dalam periode.
        $this->assertTrue($days->every(
            fn (TeacherAttendanceDay $day): bool => $day->worked_on->between($period->period_start, $period->period_end)
        ));
    }

    // ----------------------------------------------------------------- CETAK

    public function test_jurnal_kehadiran_bisa_dicetak_pemiliknya(): void
    {
        $period = $this->makePeriod();
        $period->days()->create([
            'worked_on' => '2026-07-27',
            'status' => 'hadir',
            'arrived_at' => '07:15',
            'left_at' => '15:30',
            'activities' => ['mapel_1', 'hadir_rapat'],
        ]);

        $response = $this->actingAs($this->guru)->get(route('kehadiran-asatidzah.cetak', $period));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cetak_ditolak_untuk_guru_lain(): void
    {
        $period = $this->makePeriod();

        $this->actingAs(User::factory()->create(['role' => 'tutor']))
            ->get(route('kehadiran-asatidzah.cetak', $period))
            ->assertForbidden();
    }

    public function test_super_admin_boleh_mencetak_jurnal_siapa_pun(): void
    {
        $period = $this->makePeriod();

        $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('kehadiran-asatidzah.cetak', $period))
            ->assertSuccessful();
    }

    // --------------------------------------------- REKAP LINTAS GURU & UNDUHAN

    /** Siklus dengan dua guru terisi, dipakai bersama pengujian rekap di bawah. */
    private function siklusTerisi(): User
    {
        $lain = User::factory()->create(['role' => 'tutor', 'name' => 'Ahmad']);
        $this->guru->update(['name' => 'Zainab']);

        $this->makePeriod()->days()->create([
            'worked_on' => '2026-07-27',
            'status' => 'hadir',
            'is_late' => true,
            'activities' => ['mapel_1', 'piket_datang'],
        ]);

        TeacherAttendancePeriod::forDate($lain, Carbon::parse('2026-08-01'))->days()->create([
            'worked_on' => '2026-07-28',
            'status' => 'sakit',
            'activities' => ['juziyah'],
        ]);

        return $lain;
    }

    public function test_rekap_siklus_memuat_seluruh_kolom_berkas_asli(): void
    {
        $this->siklusTerisi();

        $rekap = app(TeacherAttendanceRecap::class)->forCycle(Carbon::parse('2026-08-01'));

        // Kolom kegiatan pada rekap_kehadiran.jpeg harus ada seluruhnya, bukan
        // hanya izin/sakit dan terlambat.
        foreach (TeacherAttendanceDay::activityKeys() as $key) {
            $this->assertArrayHasKey($key, $rekap['columns']);
        }
        $this->assertSame('Izin/Sakit', $rekap['columns']['izin_sakit']);
        $this->assertSame('Terlambat', $rekap['columns']['terlambat']);

        // Urut menurut nama guru, bukan urutan pembuatan.
        $this->assertSame(['Ahmad', 'Zainab'], $rekap['rows']->pluck('nama')->all());

        $zainab = $rekap['rows']->firstWhere('nama', 'Zainab')['angka'];
        $this->assertSame(1, $zainab['terlambat']);
        $this->assertSame(1, $zainab['mapel_1']);
        $this->assertSame(1, $zainab['piket_datang']);
        $this->assertSame(0, $zainab['juziyah']);

        // Baris jumlah menjumlah seluruh guru pada siklus itu.
        $this->assertSame(1, $rekap['totals']['izin_sakit']);
        $this->assertSame(1, $rekap['totals']['juziyah']);
        $this->assertSame(2, $rekap['totals']['hari_terisi']);
    }

    public function test_rekap_siklus_kosong_tidak_meledak(): void
    {
        $rekap = app(TeacherAttendanceRecap::class)->forCycle(Carbon::parse('2026-08-01'));

        $this->assertTrue($rekap['rows']->isEmpty());
        $this->assertSame(0, $rekap['totals']['hadir']);
    }

    public function test_rekap_bisa_dicetak_pdf(): void
    {
        $this->siklusTerisi();

        $response = $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('kehadiran-asatidzah.rekap', ['siklus' => '2026-07-26']));

        $response->assertSuccessful();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }

    public function test_rekap_bisa_diunduh_sebagai_excel(): void
    {
        $this->siklusTerisi();

        $response = $this->actingAs(User::factory()->create(['role' => 'super_admin']))
            ->get(route('kehadiran-asatidzah.rekap-excel', ['siklus' => '2026-07-26']));

        $response->assertSuccessful();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));

        // Berkasnya benar-benar arsip XLSX, bukan halaman galat yang menyamar.
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_guru_biasa_tidak_boleh_mengunduh_rekap_lintas_guru(): void
    {
        $this->actingAs($this->guru)
            ->get(route('kehadiran-asatidzah.rekap-excel', ['siklus' => '2026-07-26']))
            ->assertForbidden();
    }
}
