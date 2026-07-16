<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BillResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fee_type' => $this->feeType?->name,
            'title' => $this->title,
            'label' => $this->label,
            'period_month' => $this->period_month,
            'period_year' => $this->period_year,
            'amount' => $this->amount,
            'status' => $this->status,
            'due_date' => $this->due_date?->toDateString(),
            'paid_at' => $this->paid_at?->toDateString(),
            'method' => $this->method,
        ];
    }
}
