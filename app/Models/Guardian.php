<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guardian extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'type',
        'name',
        'nik',
        'phone',
        'occupation',
        'income_range',
        'user_id',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * Akun login orang tua (opsional).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return [
            'ayah' => 'Ayah',
            'ibu' => 'Ibu',
            'wali' => 'Wali',
        ];
    }

    /**
     * Rentang penghasilan. Gabungan rentang Formulir PSB (config ppdb) dan
     * rentang lama, supaya data dari pendaftaran maupun data lama tetap tampil.
     *
     * @return array<string, string>
     */
    public static function incomeOptions(): array
    {
        return config('ppdb.income_options') + [
            '< 3.000.000' => '< Rp 3.000.000',
            '5.000.000 - 10.000.000' => 'Rp 5.000.000 - 10.000.000',
            '> 10.000.000' => '> Rp 10.000.000',
        ];
    }
}
