<?php

namespace Tests\Feature;

use App\Filament\Resources\StudentResource\Pages\ListStudents;
use App\Models\Campus;
use App\Models\Rombel;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/**
 * Impor daftar santri dari berkas "DAFTAR HADIR SANTRI ....xlsx".
 */
class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->campus = Campus::create(['name' => 'Kampus Monas']);
    }

    /**
     * Tulis berkas contoh yang meniru bentuk berkas asli.
     *
     * @param  array<string, array{judul: string, tahun: string, santri: array<int, string>}>  $sheets
     */
    private function makeWorkbook(array $sheets): string
    {
        $path = tempnam(sys_get_temp_dir(), 'santri').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);

        $pertama = true;

        foreach ($sheets as $nama => $isi) {
            if (! $pertama) {
                $writer->addNewSheetAndMakeItCurrent();
            }

            $writer->getCurrentSheet()->setName($nama);
            $pertama = false;

            $writer->addRow(Row::fromValues([$isi['judul']]));
            $writer->addRow(Row::fromValues(['TAHUN PEMBELAJARAN '.$isi['tahun']]));
            $writer->addRow(Row::fromValues(['BULAN MEI']));
            $writer->addRow(Row::fromValues(['']));
            $writer->addRow(Row::fromValues(['NO', 'NAMA', 'TANGGAL']));
            // Baris sub-kepala: angka tanggal, kolom NO kosong.
            $writer->addRow(Row::fromValues(['', '', 1, 2, 3]));

            foreach ($isi['santri'] as $i => $nama_santri) {
                $writer->addRow(Row::fromValues([$i + 1, $nama_santri]));
            }
        }

        $writer->close();

        return $path;
    }

    /**
     * Tulis berkas tabel datar seperti public/siswa/ROMBEL.xlsx.
     *
     * @param  array<int, string>  $header
     * @param  array<int, array<int, string>>  $rows
     */
    private function makeFlatWorkbook(array $header, array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'datar').'.xlsx';

        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($header));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return $path;
    }

    private function import(string $path, ?string $year = null, bool $createRombels = true): array
    {
        return app(StudentImporter::class)->import($path, $this->campus, $year, $createRombels);
    }

    // ----------------------------------------------------------- PEMBACAAN

    public function test_mengimpor_santri_dan_membuat_rombelnya(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi', 'Husna Qotrunnada'],
            ],
        ]);

        $summary = $this->import($path);

        $this->assertSame(2, $summary['students_created']);
        $this->assertSame(2, $summary['students_linked']);
        $this->assertSame(1, $summary['rombels_created']);
        $this->assertSame([], $summary['warnings']);

        $rombel = Rombel::firstOrFail();
        $this->assertSame('Awwal', $rombel->level);
        $this->assertSame("Ba'", $rombel->paralel);
        $this->assertSame('1A', $rombel->code);
        $this->assertSame('2024/2025', $rombel->academic_year);
        $this->assertSame(2, $rombel->students()->count());
    }

    public function test_tingkat_diambil_dari_judul_bukan_nama_sheet(): void
    {
        // Sheet "1A" pada berkas asli justru berisi "AWWAL BA", bukan Alif.
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi'],
            ],
            '5C' => [
                'judul' => 'DAFTAR HADIR KUTTAB KHAAMIS TA`',
                'tahun' => '2024/2025',
                'santri' => ['Zahra Salsabila'],
            ],
        ]);

        $this->import($path);

        $this->assertSame("Ba'", Rombel::where('code', '1A')->firstOrFail()->paralel);

        $khaamis = Rombel::where('code', '5C')->firstOrFail();
        $this->assertSame('Khaamis', $khaamis->level);
        $this->assertSame("Ta'", $khaamis->paralel);
    }

    public function test_ejaan_tingkat_yang_berbeda_tetap_dikenali(): void
    {
        $importer = app(StudentImporter::class);

        // Berkas menulis "TSALITS", aplikasi memakai "Tsaalits".
        $this->assertSame(
            ['Tsaalits', "Ba'"],
            $importer->parseTitle('DAFTAR HADIR KUTTAB TSALITS BA')
        );

        // Spasi ganda dan tanda kutip pada berkas asli.
        $this->assertSame(
            ["Raabi'", "Ba'"],
            $importer->parseTitle("DAFTAR HADIR KUTTAB RAABI'  BA")
        );

        // Tamhidi tidak berparalel.
        $this->assertSame(
            ['Tamhidi', null],
            $importer->parseTitle('DAFTAR HADIR KUTTAB TAMHIDI')
        );
    }

    public function test_nama_berspasi_di_depan_dirapikan(): void
    {
        $path = $this->makeWorkbook([
            '2A' => [
                'judul' => 'DAFTAR HADIR KUTTAB TSAANI BA',
                'tahun' => '2024/2025',
                'santri' => [' Fathiya Azzahra', ' Zivana Adzkia Musyaffa'],
            ],
        ]);

        $this->import($path);

        $this->assertNotNull(Student::where('name', 'Fathiya Azzahra')->first());
        $this->assertSame(0, Student::where('name', 'like', ' %')->count());
    }

    public function test_nomor_absen_ikut_tersimpan(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Santri Satu', 'Santri Dua', 'Santri Tiga'],
            ],
        ]);

        $this->import($path);

        $rombel = Rombel::firstOrFail();
        $this->assertSame(2, (int) $rombel->students()->where('students.name', 'Santri Dua')
            ->first()->pivot->roll_number);
    }

    public function test_tingkat_kuttab_santri_ikut_terisi(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi'],
            ],
        ]);

        $this->import($path);

        $this->assertSame("Awwal Ba'", Student::firstOrFail()->kuttab);
    }

    // ------------------------------------------------------------ IDEMPOTEN

    public function test_impor_ulang_tidak_menggandakan(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi', 'Husna Qotrunnada'],
            ],
        ]);

        $this->import($path);
        $kedua = $this->import($path);

        $this->assertSame(0, $kedua['students_created']);
        $this->assertSame(0, $kedua['rombels_created']);
        $this->assertSame(2, $kedua['sheets'][0]['skipped']);

        $this->assertSame(2, Student::count());
        $this->assertSame(1, Rombel::count());
    }

    public function test_santri_yang_sudah_ada_dipakai_ulang_bukan_dibuat_lagi(): void
    {
        $lama = Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Aufathan Alfarizi',
            'kuttab' => 'Diisi Manual',
            'status' => 'active',
        ]);

        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                // Ejaan huruf besar/kecil berbeda dari yang sudah ada.
                'santri' => ['AUFATHAN ALFARIZI'],
            ],
        ]);

        $summary = $this->import($path);

        $this->assertSame(0, $summary['students_created']);
        $this->assertSame(1, Student::count());

        // Isian manual tidak ditimpa oleh berkas lama.
        $this->assertSame('Diisi Manual', $lama->refresh()->kuttab);
    }

    // -------------------------------------------------------------- PILIHAN

    public function test_tahun_ajaran_bisa_ditimpa_dari_form(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi'],
            ],
        ]);

        $this->import($path, '2026/2027');

        $this->assertSame('2026/2027', Rombel::firstOrFail()->academic_year);
    }

    public function test_sheet_dilewati_bila_rombel_belum_ada_dan_pembuatan_dimatikan(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi'],
            ],
        ]);

        $summary = $this->import($path, createRombels: false);

        $this->assertSame(0, $summary['students_created']);
        $this->assertSame(0, Rombel::count());
        $this->assertStringContainsString('pembuatan rombel baru dimatikan', $summary['warnings'][0]);
    }

    public function test_nama_ganda_lintas_rombel_dilaporkan(): void
    {
        // Terjadi sungguhan pada berkas asli: "Muhammad Fatih Karim" muncul
        // di sheet tamhidi dan 6A sekaligus.
        $path = $this->makeWorkbook([
            'tamhidi' => [
                'judul' => 'DAFTAR HADIR KUTTAB TAMHIDI',
                'tahun' => '2024/2025',
                'santri' => ['Muhammad Fatih Karim'],
            ],
            '6A' => [
                'judul' => 'DAFTAR HADIR KUTTAB SAADIS BA',
                'tahun' => '2024/2025',
                'santri' => ['Muhammad Fatih Karim'],
            ],
        ]);

        $summary = $this->import($path);

        // Digabung jadi satu santri di dua rombel — tetapi tidak didiamkan.
        $this->assertSame(1, $summary['students_created']);
        $this->assertSame(2, $summary['students_linked']);
        $this->assertCount(1, $summary['warnings']);
        $this->assertStringContainsString('nama ganda', $summary['warnings'][0]);
        $this->assertStringContainsString('Muhammad Fatih Karim', $summary['warnings'][0]);
    }

    public function test_judul_tak_dikenali_dilaporkan_bukan_didiamkan(): void
    {
        $path = $this->makeWorkbook([
            'Sheet1' => [
                'judul' => 'REKAP SESUATU YANG LAIN',
                'tahun' => '2024/2025',
                'santri' => ['Seseorang'],
            ],
        ]);

        $summary = $this->import($path);

        $this->assertSame(0, $summary['students_created']);
        $this->assertStringContainsString('tidak dikenali', $summary['warnings'][0]);
    }

    // ----------------------------------------------------------- TABEL DATAR

    public function test_mengimpor_tabel_datar_biasa(): void
    {
        // Bentuk berkas public/siswa/ROMBEL.xlsx.
        $path = $this->makeFlatWorkbook(
            ['No', 'Nama Lengkap', 'Kampus / Rumah Belajar', 'Jenis Kelamin', 'Kelas (SD)'],
            [
                ['1', 'Abdurrahman Rafi', 'Kampus Monas', 'Laki-laki', 'Kelas 1'],
                ['2', ' Aliyah', 'Kampus Monas', 'Perempuan', 'Kelas 1'],
                ['3', 'Ahmad Aydan', 'Kampus Monas', 'Laki-laki', 'Kelas 5'],
            ]
        );

        $summary = $this->import($path);

        $this->assertSame(3, $summary['students_created']);
        $this->assertSame([], $summary['warnings']);

        $aliyah = Student::where('name', 'Aliyah')->firstOrFail();
        $this->assertSame('P', $aliyah->gender);
        $this->assertSame(1, $aliyah->grade_level);
        $this->assertSame($this->campus->id, $aliyah->campus_id);

        $this->assertSame(5, Student::where('name', 'Ahmad Aydan')->firstOrFail()->grade_level);

        // Tabel datar tidak menautkan ke rombel — tingkat & tahun ajarannya
        // tidak diketahui, jadi rombel tidak bisa ditentukan tanpa menebak.
        $this->assertSame(0, Rombel::count());
    }

    public function test_kolom_jenis_kelamin_tidak_terbaca_sebagai_nis(): void
    {
        // "jeNIS kelamin" memuat "nis" di tengah kata; pernah membuat kolom
        // jenis kelamin tertulis ke kolom NIS dan melanggar unique-nya.
        $path = $this->makeFlatWorkbook(
            ['No', 'Nama Lengkap', 'Jenis Kelamin'],
            [
                ['1', 'Santri Satu', 'Laki-laki'],
                ['2', 'Santri Dua', 'Laki-laki'],
            ]
        );

        $summary = $this->import($path);

        $this->assertSame(2, $summary['students_created']);
        $this->assertNull(Student::where('name', 'Santri Satu')->firstOrFail()->nis);
        $this->assertSame('L', Student::where('name', 'Santri Dua')->firstOrFail()->gender);
    }

    public function test_nama_kampus_dicocokkan_longgar(): void
    {
        // Berkas menulis "MONAS", kampus tercatat "Kampus Monas".
        $path = $this->makeFlatWorkbook(
            ['Nama Lengkap', 'Kampus'],
            [['Abdurrahman Rafi', 'MONAS']]
        );

        $summary = $this->import($path);

        $this->assertSame([], $summary['warnings']);
        $this->assertSame($this->campus->id, Student::firstOrFail()->campus_id);
    }

    public function test_kampus_tak_dikenali_jatuh_ke_pilihan_form_dan_dilaporkan(): void
    {
        $path = $this->makeFlatWorkbook(
            ['Nama Lengkap', 'Kampus'],
            [['Abdurrahman Rafi', 'KAHOI']]
        );

        $summary = $this->import($path);

        $this->assertSame(1, $summary['students_created']);
        $this->assertSame($this->campus->id, Student::firstOrFail()->campus_id);
        $this->assertStringContainsString('Kampus tidak dikenali', $summary['warnings'][0]);
        $this->assertStringContainsString('KAHOI', $summary['warnings'][0]);
    }

    public function test_impor_ulang_tabel_datar_tidak_menggandakan(): void
    {
        $path = $this->makeFlatWorkbook(
            ['Nama Lengkap', 'Jenis Kelamin'],
            [['Abdurrahman Rafi', 'Laki-laki']]
        );

        $this->import($path);
        $kedua = $this->import($path);

        $this->assertSame(0, $kedua['students_created']);
        $this->assertSame(1, $kedua['sheets'][0]['skipped']);
        $this->assertSame(1, Student::count());
    }

    public function test_kolom_kosong_melengkapi_data_yang_belum_terisi(): void
    {
        Student::create([
            'campus_id' => $this->campus->id,
            'name' => 'Abdurrahman Rafi',
            'status' => 'active',
        ]);

        $path = $this->makeFlatWorkbook(
            ['Nama Lengkap', 'Nama Panggilan'],
            [['Abdurrahman Rafi', 'Rafi']]
        );

        $summary = $this->import($path);

        $this->assertSame(0, $summary['students_created']);
        $this->assertSame(1, $summary['students_updated']);
        $this->assertSame('Rafi', Student::firstOrFail()->nickname);
    }

    public function test_santri_hasil_impor_menyimpan_penanda_pencatat(): void
    {
        $guru = User::factory()->create(['role' => 'tutor']);
        $this->actingAs($guru);

        $path = $this->makeFlatWorkbook(
            ['Nama Lengkap'],
            [['Abdurrahman Rafi']]
        );

        $this->import($path);

        // Tanpa penanda ini, santri hasil impor yang belum masuk rombel akan
        // langsung hilang dari daftar guru yang mengimpornya.
        $this->assertSame($guru->id, Student::firstOrFail()->created_by);
    }

    public function test_berkas_tanpa_kolom_nama_dilaporkan(): void
    {
        $path = $this->makeFlatWorkbook(
            ['No', 'Keterangan'],
            [['1', 'entah apa']]
        );

        $summary = $this->import($path);

        $this->assertSame(0, $summary['students_created']);
        $this->assertStringContainsString('Tidak ada sheet', $summary['warnings'][0]);
    }

    // -------------------------------------------------------------- FILAMENT

    public function test_aksi_impor_tersedia_di_menu_siswa(): void
    {
        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(ListStudents::class)
            ->assertActionExists('imporExcel')
            ->mountAction('imporExcel')
            ->assertSuccessful();
    }

    public function test_aksi_impor_menjalankan_impor_dan_membuang_unggahan(): void
    {
        $path = $this->makeWorkbook([
            '1A' => [
                'judul' => 'DAFTAR HADIR KUTTAB AWWAL BA',
                'tahun' => '2024/2025',
                'santri' => ['Aufathan Alfarizi', 'Husna Qotrunnada'],
            ],
        ]);

        // Ditaruh langsung di disk, meniru hasil unggahan FileUpload.
        $tersimpan = 'impor-santri/daftar.xlsx';
        Storage::disk('local')->put($tersimpan, file_get_contents($path));

        Livewire::actingAs(User::factory()->create(['role' => 'super_admin']))
            ->test(ListStudents::class)
            ->callAction('imporExcel', [
                'berkas' => [$tersimpan],
                'campus_id' => $this->campus->id,
                'academic_year' => null,
                'buat_rombel' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertSame(2, Student::count());
        $this->assertSame(1, Rombel::count());

        // Unggahan memuat nama santri — tidak boleh mengendap di server.
        Storage::disk('local')->assertMissing($tersimpan);
    }

    public function test_berkas_tanpa_daftar_santri_dilaporkan(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'kosong').'.xlsx';
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues(['Catatan lain-lain']));
        $writer->close();

        $summary = $this->import($path);

        $this->assertSame(0, $summary['students_created']);
        $this->assertStringContainsString('Tidak ada sheet', $summary['warnings'][0]);
    }
}
