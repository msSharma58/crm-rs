<?php

declare(strict_types=1);

namespace App\Modules\Payments\Application\Services;

use App\Core\Support\NepaliDate;
use App\Core\Tenancy\OrganizationScope;
use App\Models\Organization;
use App\Models\Payment;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Receipt numbers for Nepali accounting: one unbroken sequence per tenant per
 * Nepali fiscal year (Shrawan 1 - Ashadh end), e.g. TIL/2081-82/000042.
 */
final class ReceiptNumberGenerator
{
    private const MAX_ATTEMPTS = 5;

    /**
     * @return array{receipt_no: string, fiscal_year: string}
     */
    public function generate(Organization $organization, DateTimeInterface|CarbonInterface|string|null $paidAt = null): array
    {
        $fiscalYear = NepaliDate::fiscalYearFor($paidAt ?? now())
            ?? sprintf('%d/%02d', now()->year, (now()->year + 1) % 100);

        $prefix = $this->prefix($organization);
        $fiscalLabel = str_replace('/', '-', $fiscalYear);

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $sequence = $this->nextSequence($organization, $fiscalYear) + $attempt;
            $receiptNo = sprintf('%s/%s/%06d', $prefix, $fiscalLabel, $sequence);

            if (! $this->exists($organization, $receiptNo)) {
                return ['receipt_no' => $receiptNo, 'fiscal_year' => $fiscalYear];
            }
        }

        throw new RuntimeException('Unable to allocate a unique receipt number.');
    }

    private function nextSequence(Organization $organization, string $fiscalYear): int
    {
        return Payment::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->withTrashed()
            ->where('organization_id', $organization->id)
            ->where('fiscal_year', $fiscalYear)
            ->count() + 1;
    }

    private function exists(Organization $organization, string $receiptNo): bool
    {
        return Payment::query()
            ->withoutGlobalScope(OrganizationScope::class)
            ->withTrashed()
            ->where('organization_id', $organization->id)
            ->where('receipt_no', $receiptNo)
            ->exists();
    }

    private function prefix(Organization $organization): string
    {
        $configured = trim((string) $organization->receipt_prefix);

        if ($configured !== '') {
            return Str::upper($configured);
        }

        $initials = Str::of($organization->name)
            ->replaceMatches('/[^A-Za-z ]/', '')
            ->explode(' ')
            ->filter()
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->take(3)
            ->implode('');

        return $initials !== '' ? $initials : 'RCPT';
    }
}
