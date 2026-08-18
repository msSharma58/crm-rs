<?php

declare(strict_types=1);

namespace App\Core\Support;

/**
 * Money presentation for Nepal.
 *
 * Nepal groups digits in the lakh/crore system (1,23,45,678), not the western
 * thousands system, and printed receipts must carry the amount in words.
 */
final class Money
{
    /** Scale names, largest first, in the South Asian numbering system. */
    private const SCALES = [
        100000000000 => 'Kharab',
        1000000000 => 'Arab',
        10000000 => 'Crore',
        100000 => 'Lakh',
        1000 => 'Thousand',
        100 => 'Hundred',
    ];

    private const ONES = [
        1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six',
        7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten', 11 => 'Eleven',
        12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen',
    ];

    private const TENS = [
        2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
        6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety',
    ];

    /** 12345678.5 -> "1,23,45,678.50" */
    public static function group(float $amount, int $decimals = 2): string
    {
        $negative = $amount < 0;
        $amount = abs($amount);

        $formatted = number_format($amount, $decimals, '.', '');
        [$whole, $fraction] = array_pad(explode('.', $formatted), 2, '');

        if (strlen($whole) > 3) {
            $last3 = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
            $whole = $rest.','.$last3;
        }

        $result = $decimals > 0 ? $whole.'.'.$fraction : $whole;

        return $negative ? '-'.$result : $result;
    }

    /** "Rs. 1,23,45,678.50" */
    public static function format(float $amount, string $currency = 'NPR', int $decimals = 2): string
    {
        $symbol = $currency === 'NPR' ? 'Rs.' : $currency;

        return $symbol.' '.self::group($amount, $decimals);
    }

    /** "Rs. 1.23 Cr" — for dashboards and lead budgets. */
    public static function short(float $amount, string $currency = 'NPR'): string
    {
        $symbol = $currency === 'NPR' ? 'Rs.' : $currency;
        $abs = abs($amount);

        [$divisor, $suffix] = match (true) {
            $abs >= 10000000 => [10000000, 'Cr'],
            $abs >= 100000 => [100000, 'L'],
            $abs >= 1000 => [1000, 'K'],
            default => [1, ''],
        };

        $value = rtrim(rtrim(number_format($amount / $divisor, 2, '.', ''), '0'), '.');

        return trim("{$symbol} {$value} {$suffix}");
    }

    /** Amount in words for printed receipts. */
    public static function inWords(float $amount, string $currency = 'NPR'): string
    {
        $negative = $amount < 0;
        $amount = round(abs($amount), 2);

        $rupees = (int) floor($amount);
        $paisa = (int) round(($amount - $rupees) * 100);

        $unit = $currency === 'NPR' ? 'Rupees' : $currency;
        $words = $unit.' '.self::wordsFor($rupees);

        if ($paisa > 0) {
            $words .= ' and '.self::wordsFor($paisa).' Paisa';
        }

        return ($negative ? 'Minus ' : '').$words.' Only';
    }

    private static function wordsFor(int $number): string
    {
        if ($number === 0) {
            return 'Zero';
        }

        $parts = [];

        foreach (self::SCALES as $value => $name) {
            if ($number >= $value) {
                $count = intdiv($number, $value);
                $parts[] = self::wordsFor($count).' '.$name;
                $number %= $value;
            }
        }

        if ($number >= 20) {
            $parts[] = self::TENS[intdiv($number, 10)];
            $number %= 10;
        }

        if ($number > 0) {
            $parts[] = self::ONES[$number];
        }

        return implode(' ', $parts);
    }
}
