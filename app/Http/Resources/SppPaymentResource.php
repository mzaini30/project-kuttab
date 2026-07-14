<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SppPaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'period_month' => $this->period_month,
            'period_year' => $this->period_year,
            'period_label' => $this->period_label,
            'amount' => $this->amount,
            'status' => $this->status,
            'paid_at' => $this->paid_at?->toDateString(),
            'method' => $this->method,
        ];
    }
}
