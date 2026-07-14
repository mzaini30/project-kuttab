<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'start_time' => $this->start_time?->toIso8601String(),
            'end_time' => $this->end_time?->toIso8601String(),
            'link' => $this->link,
            'subject' => [
                'id' => $this->subject?->id,
                'name' => $this->subject?->name,
            ],
            'tutor' => [
                'id' => $this->tutor?->id,
                'name' => $this->tutor?->name,
            ],
            'campus' => $this->campus ? [
                'id' => $this->campus->id,
                'name' => $this->campus->name,
            ] : null,
            // Daftar siswa peserta (di-load bila diminta)
            'students' => StudentResource::collection($this->whenLoaded('students')),
        ];
    }
}
