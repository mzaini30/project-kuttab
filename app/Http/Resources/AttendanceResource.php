<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\URL;

class AttendanceResource extends JsonResource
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
            'schedule_id' => $this->schedule_id,
            'student_id' => $this->student_id,
            'submitted_by' => $this->submitted_by,
            'status' => $this->status,
            'notes' => $this->notes,
            // Tautan privat bertanda tangan, berlaku lima menit.
            'attachment_url' => $this->attachment ? URL::temporarySignedRoute(
                'attendance.attachment', now()->addMinutes(5), ['attendance' => $this->id]
            ) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'schedule' => new ScheduleResource($this->whenLoaded('schedule')),
            'student' => new StudentResource($this->whenLoaded('student')),
        ];
    }
}
