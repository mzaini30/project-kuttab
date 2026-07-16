<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Data pendaftaran tambahan santri (mengikuti form pendaftaran).
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('nik')->nullable()->after('nis');              // NIK calon santri
            $table->string('previous_school')->nullable()->after('address'); // Asal sekolah
            $table->string('registration_class')->nullable()->after('previous_school'); // mis. Kuttab Awwal
            $table->date('registered_at')->nullable()->after('registration_class');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['nik', 'previous_school', 'registration_class', 'registered_at']);
        });
    }
};
