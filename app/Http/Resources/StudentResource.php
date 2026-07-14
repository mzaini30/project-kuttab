<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nis' => $this->nis,
            'name' => $this->name,
            'nickname' => $this->nickname,
            'gender' => $this->gender,
            'grade_level' => $this->grade_level,
            'grade_label' => $this->grade_label,
            'status' => $this->status,
            'campus' => [
                'id' => $this->campus?->id,
                'name' => $this->campus?->name,
            ],
        ];
    }
}
