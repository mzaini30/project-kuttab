<?php

namespace Database\Seeders;

use App\Models\Rombel;
use App\Models\ScoreSheet;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ScoreSheetSeeder extends Seeder
{
    /**
     * Lembar Olah Nilai Mapel untuk tiap rombel.
     *
     * - Mapel "Kisah" diisi lengkap (5 pertemuan sikap + ujian, tugas, ulangan,
     *   MID, semester) sehingga nilai rapot & predikat langsung terlihat.
     * - Mapel "Matematika" sengaja diisi sebagian saja, mewakili lembar yang
     *   masih dalam proses penilaian.
     *
     * Idempoten: lembar dicari lewat (rombel, mapel, semester, tahun ajaran),
     * baris nilai memakai updateOrCreate agar nilai selalu konsisten.
     */
    private const ASPECTS = [20, 25, 30];

    public function run(): void
    {
        $tutors = User::where('role', 'tutor')->orderBy('id')->get();
        $rombels = Rombel::with('students')->orderBy('id')->get();

        $lengkap = Subject::where('name', 'Kisah')->first();
        $sebagian = Subject::where('name', 'Matematika')->first();

        if ($tutors->isEmpty() || $rombels->isEmpty() || ! $lengkap) {
            return;
        }

        $year = (int) now()->year;
        $academicYear = ($year - 1).'/'.$year;

        foreach ($rombels as $i => $rombel) {
            $tutor = $tutors[$i % $tutors->count()];

            $this->makeSheet($rombel, $lengkap, $tutor, $academicYear, penuh: true);

            // Hanya rombel pertama yang punya lembar kedua (contoh belum lengkap).
            if ($i === 0 && $sebagian) {
                $this->makeSheet($rombel, $sebagian, $tutor, $academicYear, penuh: false);
            }
        }
    }

    private function makeSheet(
        Rombel $rombel,
        Subject $subject,
        User $tutor,
        string $academicYear,
        bool $penuh,
    ): void {
        $sheet = ScoreSheet::firstOrCreate(
            [
                'rombel_id' => $rombel->id,
                'subject_id' => $subject->id,
                'semester' => 1,
                'academic_year' => $academicYear,
            ],
            [
                'tutor_id' => $tutor->id,
                'created_by' => $tutor->id,
                'notes' => $penuh ? null : 'Penilaian masih berjalan.',
            ],
        );

        foreach ($rombel->students as $student) {
            $sheet->rows()->updateOrCreate(
                ['student_id' => $student->id],
                $penuh
                    ? $this->nilaiLengkap($student, $subject)
                    : $this->nilaiSebagian($student),
            );
        }
    }

    /**
     * Satu semester penuh: sikap 5 pertemuan + 2 ujian, 2 tugas, 3 ulangan.
     *
     * @return array<string, mixed>
     */
    private function nilaiLengkap(Student $student, Subject $subject): array
    {
        $seed = $student->id;

        $pertemuan = [];
        for ($m = 0; $m < 5; $m++) {
            $pertemuan[] = [
                'd' => $this->aspek($seed, $m * 3),
                't' => $this->aspek($seed, $m * 3 + 1),
                'a' => $this->aspek($seed, $m * 3 + 2),
            ];
        }

        return [
            'attitude_meetings' => $pertemuan,
            // Saat ujian santri umumnya lebih tertib; nilai cenderung tinggi.
            'attitude_mid' => ['d' => 30, 't' => 30, 'j' => $this->aspek($seed, 21)],
            'attitude_semester' => ['d' => 30, 't' => $this->aspek($seed, 22), 'j' => 30],
            'assignments' => [
                ['score' => $this->nilai($seed, 1)],
                ['score' => $this->nilai($seed, 2)],
            ],
            'quizzes' => [
                ['score' => $this->nilai($seed, 3)],
                ['score' => $this->nilai($seed, 4)],
                ['score' => $this->nilai($seed, 5)],
            ],
            'mid_score' => $this->nilai($seed, 6),
            'semester_score' => $this->nilai($seed, 7),
            'description' => $this->deskripsi($student, $subject),
        ];
    }

    /**
     * Baru sebagian: 2 pertemuan sikap & 1 tugas, tanpa ujian.
     *
     * @return array<string, mixed>
     */
    private function nilaiSebagian(Student $student): array
    {
        $seed = $student->id;

        return [
            'attitude_meetings' => [
                ['d' => $this->aspek($seed, 31), 't' => $this->aspek($seed, 32), 'a' => $this->aspek($seed, 33)],
                ['d' => $this->aspek($seed, 34), 't' => $this->aspek($seed, 35), 'a' => $this->aspek($seed, 36)],
            ],
            'attitude_mid' => null,
            'attitude_semester' => null,
            'assignments' => [['score' => $this->nilai($seed, 8)]],
            'quizzes' => [],
            'mid_score' => null,
            'semester_score' => null,
            'description' => null,
        ];
    }

    /**
     * Nilai aspek sikap deterministik: 20, 25, atau 30.
     */
    private function aspek(int $seed, int $offset): int
    {
        // Pengali offset tidak boleh kelipatan 3, agar tiap aspek benar-benar
        // bervariasi (bukan selalu bernilai sama untuk satu santri).
        return self::ASPECTS[($seed * 7 + $offset * 5) % 3];
    }

    /**
     * Nilai akademik deterministik pada rentang 60–100 (kelipatan 5).
     */
    private function nilai(int $seed, int $offset): int
    {
        return 60 + ((($seed * 13 + $offset * 17) % 9) * 5);
    }

    private function deskripsi(Student $student, Subject $subject): string
    {
        $panggilan = $student->nickname ?: $student->name;

        return "Alhamdulillah, ananda {$panggilan} menunjukkan pemahaman yang baik pada mata pelajaran "
            .strtolower($subject->name)
            .'. Adab dalam bermajelis terus ditingkatkan. Barokallahu fiik.';
    }
}
