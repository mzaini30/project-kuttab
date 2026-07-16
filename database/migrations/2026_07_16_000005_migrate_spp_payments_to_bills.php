<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migrasikan data spp_payments lama ke bills (fee_type "SPP Bulanan"),
     * lalu hapus tabel spp_payments. Aman untuk DB produksi maupun fresh.
     */
    public function up(): void
    {
        if (! Schema::hasTable('spp_payments')) {
            return;
        }

        // Hanya migrasikan bila ada data lama (mis. di DB produksi). Pada fresh
        // migrate tabel kosong sehingga tak perlu membuat fee_type "SPP Bulanan"
        // di sini (biar dibuat oleh seeder / aplikasi).
        if (DB::table('spp_payments')->count() > 0) {
            $feeTypeId = DB::table('fee_types')->where('name', 'SPP Bulanan')->value('id')
                ?? DB::table('fee_types')->insertGetId([
                    'name' => 'SPP Bulanan',
                    'is_recurring' => true,
                    'description' => 'Iuran bulanan santri.',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('spp_payments')->orderBy('id')->each(function ($row) use ($feeTypeId) {
            DB::table('bills')->insert([
                'student_id' => $row->student_id,
                'fee_type_id' => $feeTypeId,
                'title' => null,
                'period_month' => $row->period_month,
                'period_year' => $row->period_year,
                'amount' => $row->amount,
                'status' => $row->status,
                'due_date' => null,
                'paid_at' => $row->paid_at,
                'method' => $row->method,
                'notes' => $row->notes,
                'recorded_by' => $row->recorded_by,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
            });
        }

        Schema::dropIfExists('spp_payments');
    }

    public function down(): void
    {
        // Bangun ulang struktur spp_payments (tanpa mengembalikan data).
        if (Schema::hasTable('spp_payments')) {
            return;
        }

        Schema::create('spp_payments', function ($table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->unsignedTinyInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedInteger('amount');
            $table->enum('status', ['unpaid', 'paid', 'pending'])->default('unpaid');
            $table->date('paid_at')->nullable();
            $table->string('method')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'period_month', 'period_year']);
        });
    }
};
