<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportCardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'semester' => $this->semester,
            'semester_label' => $this->semester_label,
            'academic_year' => $this->academic_year,
            'homeroom_note' => $this->homeroom_note,
            'average_score' => $this->average_score,
            'grades' => $this->whenLoaded('grades', fn () => $this->grades->map(fn ($grade) => [
                'subject' => $grade->subject?->name,
                'score' => $grade->score,
                'note' => $grade->note,
            ])),
        ];
    }
}
