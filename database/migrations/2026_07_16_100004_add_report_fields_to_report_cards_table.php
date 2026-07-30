<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lengkapi rapot akademik agar sesuai contoh Kuttab Baitul Izzah:
     * - jenis rapot (MID / Semester)
     * - snapshot kuttab santri saat rapot terbit
     * - rekap ketidakhadiran (sakit / izin / tanpa keterangan)
     * - keputusan kenaikan kelas + tujuan kuttab berikutnya
     * - saran kepala kuttab
     * - penandatangan: wali kelas & kepala kuttab
     *
     * Unique lama (student, semester, tahun) diperluas dengan `type` agar
     * rapot MID dan Semester bisa berdampingan untuk periode yang sama.
     */
    public function up(): void
    {
        Schema::table('report_cards', function (Blueprint $table) {
            if (! Schema::hasColumn('report_cards', 'type')) {
                $table->string('type')->default('semester')->after('student_id'); // mid | semester
            }
            if (! Schema::hasColumn('report_cards', 'kuttab')) {
                $table->string('kuttab')->nullable()->after('academic_year');
            }
            if (! Schema::hasColumn('report_cards', 'sick_days')) {
                $table->unsignedSmallInteger('sick_days')->default(0)->after('homeroom_note');
            }
            if (! Schema::hasColumn('report_cards', 'permit_days')) {
                $table->unsignedSmallInteger('permit_days')->default(0)->after('sick_days');
            }
            if (! Schema::hasColumn('report_cards', 'absent_days')) {
                $table->unsignedSmallInteger('absent_days')->default(0)->after('permit_days'); // tanpa keterangan
            }
            if (! Schema::hasColumn('report_cards', 'promotion_status')) {
                $table->string('promotion_status')->nullable()->after('absent_days'); // naik | tinggal
            }
            if (! Schema::hasColumn('report_cards', 'next_kuttab')) {
                $table->string('next_kuttab')->nullable()->after('promotion_status');
            }
            if (! Schema::hasColumn('report_cards', 'principal_note')) {
                $table->text('principal_note')->nullable()->after('next_kuttab'); // Saran kepala kuttab
            }
            if (! Schema::hasColumn('report_cards', 'homeroom_teacher_id')) {
                $table->foreignId('homeroom_teacher_id')->nullable()->after('principal_note')
                    ->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('report_cards', 'principal_id')) {
                $table->foreignId('principal_id')->nullable()->after('homeroom_teacher_id')
                    ->constrained('users')->nullOnDelete();
            }
        });

        // Perluas unique index agar menyertakan `type`.
        try {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->dropUnique(['student_id', 'semester', 'academic_year']);
            });
        } catch (\Throwable $e) {
            // Index lama sudah tidak ada — abaikan.
        }

        try {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->unique(['student_id', 'semester', 'academic_year', 'type'], 'report_cards_unique');
            });
        } catch (\Throwable $e) {
            // Index baru sudah ada — abaikan.
        }
    }

    public function down(): void
    {
        try {
            Schema::table('report_cards', function (Blueprint $table) {
                $table->dropUnique('report_cards_unique');
            });
        } catch (\Throwable $e) {
            // abaikan
        }

        Schema::table('report_cards', function (Blueprint $table) {
            foreach (['homeroom_teacher_id', 'principal_id'] as $fk) {
                if (Schema::hasColumn('report_cards', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach ([
                'type', 'kuttab', 'sick_days', 'permit_days', 'absent_days',
                'promotion_status', 'next_kuttab', 'principal_note',
            ] as $column) {
                if (Schema::hasColumn('report_cards', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('report_cards', function (Blueprint $table) {
            $table->unique(['student_id', 'semester', 'academic_year']);
        });
    }
};
