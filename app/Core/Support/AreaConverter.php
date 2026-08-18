<?php

declare(strict_types=1);

namespace App\Core\Support;

use App\Enums\AreaUnit;

/**
 * Converts between the Nepali land measurement systems and the normalised
 * square-foot value stored on units.
 */
final class AreaConverter
{
    public static function toSqft(float $value, AreaUnit|string $unit): float
    {
        return round($value * self::unit($unit)->inSqft(), 2);
    }

    public static function fromSqft(float $sqft, AreaUnit|string $unit): float
    {
        return round($sqft / self::unit($unit)->inSqft(), 4);
    }

    /** Converted without an intermediate rounding step, so sub-unit ratios stay exact. */
    public static function convert(float $value, AreaUnit|string $from, AreaUnit|string $to): float
    {
        return round($value * self::unit($from)->inSqft() / self::unit($to)->inSqft(), 4);
    }

    /**
     * Ropani-aana-paisa-daam breakdown, the way hill/valley land is quoted.
     *
     * @return array{ropani:int, aana:int, paisa:int, daam:float}
     */
    public static function hillBreakdown(float $sqft): array
    {
        $remaining = $sqft;

        $ropani = (int) floor($remaining / AreaUnit::Ropani->inSqft());
        $remaining -= $ropani * AreaUnit::Ropani->inSqft();

        $aana = (int) floor($remaining / AreaUnit::Aana->inSqft());
        $remaining -= $aana * AreaUnit::Aana->inSqft();

        $paisa = (int) floor($remaining / AreaUnit::Paisa->inSqft());
        $remaining -= $paisa * AreaUnit::Paisa->inSqft();

        return [
            'ropani' => $ropani,
            'aana' => $aana,
            'paisa' => $paisa,
            'daam' => round($remaining / AreaUnit::Daam->inSqft(), 2),
        ];
    }

    /**
     * Bigha-kattha-dhur breakdown, the way Terai land is quoted.
     *
     * @return array{bigha:int, kattha:int, dhur:float}
     */
    public static function teraiBreakdown(float $sqft): array
    {
        $remaining = $sqft;

        $bigha = (int) floor($remaining / AreaUnit::Bigha->inSqft());
        $remaining -= $bigha * AreaUnit::Bigha->inSqft();

        $kattha = (int) floor($remaining / AreaUnit::Kattha->inSqft());
        $remaining -= $kattha * AreaUnit::Kattha->inSqft();

        return [
            'bigha' => $bigha,
            'kattha' => $kattha,
            'dhur' => round($remaining / AreaUnit::Dhur->inSqft(), 2),
        ];
    }

    /**
     * Human-readable area in the system the buyer thinks in.
     * hill  -> "1-4-2-0" (ropani-aana-paisa-daam)
     * terai -> "1-5-10" (bigha-kattha-dhur)
     */
    public static function format(?float $sqft, string $system = 'metric'): ?string
    {
        if ($sqft === null) {
            return null;
        }

        if ($system === 'hill') {
            $parts = self::hillBreakdown($sqft);

            return sprintf(
                '%d-%d-%d-%s ropani-aana-paisa-daam',
                $parts['ropani'],
                $parts['aana'],
                $parts['paisa'],
                self::trim($parts['daam']),
            );
        }

        if ($system === 'terai') {
            $parts = self::teraiBreakdown($sqft);

            return sprintf(
                '%d-%d-%s bigha-kattha-dhur',
                $parts['bigha'],
                $parts['kattha'],
                self::trim($parts['dhur']),
            );
        }

        return number_format($sqft, 2).' sq. ft.';
    }

    private static function unit(AreaUnit|string $unit): AreaUnit
    {
        return $unit instanceof AreaUnit ? $unit : AreaUnit::from($unit);
    }

    private static function trim(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }
}
