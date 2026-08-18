<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Support\NepaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'amount' => $this->amount,
            'due_date' => $this->due_date?->toDateString(),
            'due_date_bs' => NepaliDate::fromAd($this->due_date)?->toDateString(),
            'due_date_bs_formatted' => NepaliDate::fromAd($this->due_date)?->format(),
            'status' => $this->status,
            'sequence' => $this->sequence,
        ];
    }
}
