<?php

declare(strict_types=1);

namespace App\Rules;

use App\Core\Support\NepaliPhone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function __construct(
        private readonly bool $mobileOnly = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value) || ! NepaliPhone::isValid($value)) {
            $fail('The :attribute must be a valid Nepali phone number (e.g. 9841234567) or an international number with country code.');

            return;
        }

        if ($this->mobileOnly && ! NepaliPhone::isMobile($value)) {
            $fail('The :attribute must be a mobile number so SMS and WhatsApp follow-ups can be delivered.');
        }
    }
}
