<?php

declare(strict_types=1);

namespace App\Core\Support;

/**
 * Phone normalisation for Nepal.
 *
 * Numbers arrive from Facebook Lead Ads, CSV imports, WhatsApp and walk-in
 * forms in every shape: 9841234567, 984-123 4567, 00977 9841234567,
 * +977-9841234567. Without one canonical form, duplicate-lead detection and
 * WhatsApp/SMS delivery both break. Stored form is always E.164.
 *
 * Foreign numbers are preserved (NRN buyers are a real segment) as long as
 * they carry an explicit country code.
 */
final class NepaliPhone
{
    public const COUNTRY_CODE = '977';

    /** NTC, Ncell, Smart and CDMA mobile prefixes are all 10 digits from 96-98. */
    private const MOBILE_PATTERN = '/^9[678]\d{8}$/';

    /** Landline: area code (1-3 digits, no leading zero) + subscriber number. */
    private const LANDLINE_PATTERN = '/^[1-9]\d{6,8}$/';

    /**
     * Convert any input to E.164, or null when it cannot be a real number.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);

        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D/', '', $trimmed) ?? '';

        if ($digits === '') {
            return null;
        }

        // 00 international prefix behaves like a leading +.
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
            $hasPlus = true;
        }

        // Explicit foreign country code — keep it as given.
        if ($hasPlus && ! str_starts_with($digits, self::COUNTRY_CODE)) {
            return strlen($digits) >= 8 && strlen($digits) <= 15 ? '+'.$digits : null;
        }

        if (str_starts_with($digits, self::COUNTRY_CODE)) {
            $digits = substr($digits, strlen(self::COUNTRY_CODE));
        }

        // Trunk prefix used when dialling domestically (01-4444444).
        $national = ltrim($digits, '0');

        if (! self::isValidNationalNumber($national)) {
            return null;
        }

        return '+'.self::COUNTRY_CODE.$national;
    }

    public static function isValid(?string $raw): bool
    {
        return self::normalize($raw) !== null;
    }

    public static function isMobile(?string $raw): bool
    {
        $normalized = self::normalize($raw);

        if ($normalized === null || ! str_starts_with($normalized, '+'.self::COUNTRY_CODE)) {
            return false;
        }

        return (bool) preg_match(self::MOBILE_PATTERN, substr($normalized, 4));
    }

    /**
     * Digits only, as WhatsApp Cloud API and most Nepali SMS gateways expect
     * (no plus sign).
     */
    public static function toDialable(?string $raw): ?string
    {
        $normalized = self::normalize($raw);

        return $normalized === null ? null : ltrim($normalized, '+');
    }

    /** Human display: +977 9841-234567 */
    public static function forDisplay(?string $raw): ?string
    {
        $normalized = self::normalize($raw);

        if ($normalized === null) {
            return null;
        }

        if (! str_starts_with($normalized, '+'.self::COUNTRY_CODE)) {
            return $normalized;
        }

        $national = substr($normalized, 4);

        if (preg_match(self::MOBILE_PATTERN, $national)) {
            return sprintf('+%s %s-%s', self::COUNTRY_CODE, substr($national, 0, 4), substr($national, 4));
        }

        return sprintf('+%s %s', self::COUNTRY_CODE, $national);
    }

    private static function isValidNationalNumber(string $national): bool
    {
        return (bool) preg_match(self::MOBILE_PATTERN, $national)
            || (bool) preg_match(self::LANDLINE_PATTERN, $national);
    }
}
