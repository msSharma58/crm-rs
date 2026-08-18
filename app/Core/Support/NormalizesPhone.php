<?php

declare(strict_types=1);

namespace App\Core\Support;

/**
 * Canonicalises the `phone` attribute to E.164 on write.
 *
 * Leads reach the CRM from Facebook forms, CSV imports, WhatsApp and manual
 * entry, each with its own formatting. Normalising at the model boundary means
 * duplicate detection, search and messaging all compare the same string —
 * whatever wrote the row.
 */
trait NormalizesPhone
{
    public function setPhoneAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['phone'] = null;

            return;
        }

        // Unparseable values are kept as typed rather than dropped: the column is
        // often required, and a bad number is still a lead worth chasing.
        $this->attributes['phone'] = NepaliPhone::normalize($value) ?? trim($value);
    }
}
