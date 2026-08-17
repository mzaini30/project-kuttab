<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Kurikulum baku Tahsin & Tahfidz Kuttab per jenjang per bulan.
 *
 * Rujukan silabus, bukan capaian operasional — bandingkan dengan
 * {@see MonthlyTarget} yang menyimpan target per halaqah per kampus.
 */
class QuranCurriculum extends Model
{
    use HasFactory;

    protected $table = 'quran_curriculums';

    protected $fillable = [
        'grade',
        'grade_order',
        'month',
        'month_order',
        'tahsin',
        'tahfidz',
    ];

    /**
     * Jenjang Kuttab berurut, dari yang termuda.
     *
     * @return array<string, string>
     */
    public static function gradeOptions(): array
    {
        return [
            'Tamhidi' => 'Tamhidi',
            'Awwal' => 'Awwal',
            'Tsaani' => 'Tsaani',
            'Tsaalits' => 'Tsaalits',
            'Raabi\'' => 'Raabi\'',
            'Khaamis' => 'Khaamis',
            'Saadis' => 'Saadis',
        ];
    }

    /**
     * Bulan tahun ajaran berurut mulai Juli.
     *
     * @return array<string, string>
     */
    public static function monthOptions(): array
    {
        return [
            'Juli' => 'Juli',
            'Agustus' => 'Agustus',
            'September' => 'September',
            'Oktober' => 'Oktober',
            'November' => 'November',
            'Desember' => 'Desember',
            'Januari' => 'Januari',
            'Februari' => 'Februari',
            'Maret' => 'Maret',
            'April' => 'April',
            'Mei' => 'Mei',
            'Juni' => 'Juni',
        ];
    }

    public static function gradeOrder(string $grade): int
    {
        return array_search($grade, array_keys(self::gradeOptions()), true) + 1;
    }

    public static function monthOrder(string $month): int
    {
        return array_search($month, array_keys(self::monthOptions()), true) + 1;
    }
}
