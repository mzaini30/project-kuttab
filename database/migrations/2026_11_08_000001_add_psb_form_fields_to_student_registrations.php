<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyamakan isian formulir PPDB dengan Formulir PSB cetak
     * (docs/Formulir PSB 2027-2028.pdf): identitas & kondisi anak,
     * serta data lengkap ayah, ibu, dan wali.
     */
    public function up(): void
    {
        Schema::table('student_registrations', function (Blueprint $table) {
            // A. Identitas anak
            $table->unsignedTinyInteger('child_order')->nullable()->after('address');
            $table->unsignedSmallInteger('height_cm')->nullable()->after('child_order');
            $table->string('blood_type', 3)->nullable()->after('height_cm');

            // B. Kondisi anak
            $table->string('birth_weight')->nullable()->after('blood_type');
            $table->text('medical_history')->nullable()->after('birth_weight');
            $table->string('immunizations')->nullable()->after('medical_history');
            $table->string('allergies')->nullable()->after('immunizations');

            // C. Orang tua / wali
            foreach (['father', 'mother', 'guardian'] as $who) {
                $table->string("{$who}_nik")->nullable();
                $table->string("{$who}_birth_place")->nullable();
                $table->date("{$who}_birth_date")->nullable();
                $table->string("{$who}_education")->nullable();
                $table->string("{$who}_income")->nullable();
                $table->string("{$who}_address")->nullable();
            }
            $table->string('guardian_occupation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('student_registrations', function (Blueprint $table) {
            $columns = ['child_order', 'height_cm', 'blood_type', 'birth_weight', 'medical_history',
                'immunizations', 'allergies', 'guardian_occupation'];
            foreach (['father', 'mother', 'guardian'] as $who) {
                foreach (['nik', 'birth_place', 'birth_date', 'education', 'income', 'address'] as $field) {
                    $columns[] = "{$who}_{$field}";
                }
            }
            $table->dropColumn($columns);
        });
    }
};
