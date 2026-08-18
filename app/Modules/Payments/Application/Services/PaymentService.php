<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Services;

use App\Core\Support\NepaliDate;
use App\Core\Tenancy\OrganizationScope;
use App\Core\Tenancy\TenantContext;
use App\Models\Booking;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\PaymentSchedule;
use App\Models\Refund;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class PaymentService
{
    public function __construct(
        private readonly ReceiptNumberGenerator $receiptNumbers,
    ) {}

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Payment::query()
            ->with(['customer', 'booking', 'paymentSchedule', 'recorder'])
            ->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        return $query->paginate($perPage);
    }

    public function find(int $id): ?Payment
    {
        return Payment::with(['customer', 'booking', 'paymentSchedule', 'refunds'])->find($id);
    }

    public function record(array $data): Payment
    {
        return DB::transaction(function () use ($data): Payment {
            $data['recorded_by'] ??= Auth::id();
            $data['paid_at'] ??= now()->toDateString();
            $data['status'] ??= 'completed';
            $data['fiscal_year'] ??= NepaliDate::fiscalYearFor($data['paid_at']);

            if (empty($data['receipt_no'])) {
                $organization = $this->resolveOrganization($data);

                if ($organization !== null) {
                    $allocated = $this->receiptNumbers->generate($organization, $data['paid_at']);
                    $data['receipt_no'] = $allocated['receipt_no'];
                    $data['fiscal_year'] = $allocated['fiscal_year'];
                }
            }

            $payment = Payment::create($data);

            if (! empty($data['payment_schedule_id'])) {
                $this->updateScheduleStatus((int) $data['payment_schedule_id'], (float) $data['amount']);
            }

            return $payment->load(['customer', 'booking', 'paymentSchedule']);
        });
    }

    public function refund(Payment $payment, array $data): Refund
    {
        return DB::transaction(function () use ($payment, $data): Refund {
            $refund = Refund::create([
                'payment_id' => $payment->id,
                'amount' => $data['amount'],
                'reason' => $data['reason'] ?? null,
                'processed_by' => Auth::id(),
                'processed_at' => now(),
            ]);

            $payment->update(['status' => 'refunded']);

            return $refund;
        });
    }

    /**
     * Receipts are numbered per tenant, so the organization has to be resolved
     * before the row exists — from the payload, the booking, or tenant context.
     */
    private function resolveOrganization(array $data): ?Organization
    {
        $organizationId = $data['organization_id'] ?? null;

        if ($organizationId === null && ! empty($data['booking_id'])) {
            $organizationId = Booking::query()
                ->withoutGlobalScope(OrganizationScope::class)
                ->whereKey($data['booking_id'])
                ->value('organization_id');
        }

        $organizationId ??= app(TenantContext::class)->getOrganizationId();

        return $organizationId === null ? null : Organization::find($organizationId);
    }

    private function updateScheduleStatus(int $scheduleId, float $amount): void
    {
        $schedule = PaymentSchedule::find($scheduleId);

        if ($schedule === null) {
            return;
        }

        $paidTotal = $schedule->payments()->where('status', 'completed')->sum('amount') + $amount;

        if ($paidTotal >= (float) $schedule->amount) {
            $schedule->update(['status' => 'paid']);
        } elseif ($paidTotal > 0) {
            $schedule->update(['status' => 'partial']);
        }
    }
}
