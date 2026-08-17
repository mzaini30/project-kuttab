<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Facility extends Model
{
    use HasFactory;

    protected $fillable = [
        'campus_id',
        'facility_category_id',
        'name',
        'quantity',
        'condition',
        'acquired_date',
        'purchase_price',
        'notes',
        'special_notes',
        'photo_path',
        'video_path',
    ];

    protected function casts(): array
    {
        return [
            'acquired_date' => 'date',
            'purchase_price' => 'integer',
        ];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FacilityCategory::class, 'facility_category_id');
    }
}
