<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Core\Support\Money;
use App\Core\Support\NepaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'amount_formatted' => Money::format((float) $this->amount),
            'amount_in_words' => Money::inWords((float) $this->amount),
            'method' => $this->method,
            'status' => $this->status,
            'receipt_no' => $this->receipt_no,
            'fiscal_year' => $this->fiscal_year,
            'paid_at' => $this->paid_at?->toDateString(),
            'paid_at_bs' => NepaliDate::fromAd($this->paid_at)?->toDateString(),
            'paid_at_bs_formatted' => NepaliDate::fromAd($this->paid_at)?->format(),
            'notes' => $this->notes,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'booking' => new BookingResource($this->whenLoaded('booking')),
            'payment_schedule' => new PaymentScheduleResource($this->whenLoaded('paymentSchedule')),
            'recorder' => new UserResource($this->whenLoaded('recorder')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
