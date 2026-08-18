<?php

declare(strict_types=1);

namespace App\Core\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Bikram Sambat <-> Gregorian conversion.
 *
 * Every customer-facing date in Nepal (receipts, payment schedules, bookings)
 * is read in BS. Storage stays Gregorian; BS is a presentation concern.
 */
final class NepaliDate
{
    public function __construct(
        public readonly int $year,
        public readonly int $month,
        public readonly int $day,
    ) {
        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Invalid BS month: {$month}");
        }

        if ($day < 1 || $day > self::daysInMonth($year, $month)) {
            throw new InvalidArgumentException("Invalid BS date: {$year}-{$month}-{$day}");
        }
    }

    public static function supports(int $bsYear): bool
    {
        return isset(NepaliCalendar::MONTHS[$bsYear]);
    }

    public static function daysInMonth(int $bsYear, int $bsMonth): int
    {
        if (! self::supports($bsYear)) {
            throw new InvalidArgumentException("BS year {$bsYear} is outside the supported calendar range.");
        }

        return NepaliCalendar::MONTHS[$bsYear][$bsMonth - 1];
    }

    /**
     * Convert a Gregorian date to BS. Returns null when the date falls outside
     * the published calendar range rather than guessing.
     */
    public static function fromAd(DateTimeInterface|string|null $date): ?self
    {
        if ($date === null || $date === '') {
            return null;
        }

        $ad = $date instanceof DateTimeInterface
            ? CarbonImmutable::instance($date)->startOfDay()
            : CarbonImmutable::parse($date)->startOfDay();

        $epoch = CarbonImmutable::parse(NepaliCalendar::EPOCH_AD)->startOfDay();
        $offset = (int) $epoch->diffInDays($ad, false);

        if ($offset < 0) {
            return null;
        }

        $year = NepaliCalendar::MIN_YEAR;

        while (isset(NepaliCalendar::MONTHS[$year])) {
            $yearDays = array_sum(NepaliCalendar::MONTHS[$year]);

            if ($offset < $yearDays) {
                break;
            }

            $offset -= $yearDays;
            $year++;
        }

        if (! self::supports($year)) {
            return null;
        }

        $month = 1;

        while ($offset >= NepaliCalendar::MONTHS[$year][$month - 1]) {
            $offset -= NepaliCalendar::MONTHS[$year][$month - 1];
            $month++;
        }

        return new self($year, $month, $offset + 1);
    }

    public function toAd(): CarbonImmutable
    {
        $days = 0;

        for ($year = NepaliCalendar::MIN_YEAR; $year < $this->year; $year++) {
            $days += array_sum(NepaliCalendar::MONTHS[$year]);
        }

        for ($month = 1; $month < $this->month; $month++) {
            $days += NepaliCalendar::MONTHS[$this->year][$month - 1];
        }

        $days += $this->day - 1;

        return CarbonImmutable::parse(NepaliCalendar::EPOCH_AD)->startOfDay()->addDays($days);
    }

    public static function today(): ?self
    {
        return self::fromAd(CarbonImmutable::now('Asia/Kathmandu'));
    }

    /** 2082-04-15 */
    public function toDateString(): string
    {
        return sprintf('%04d-%02d-%02d', $this->year, $this->month, $this->day);
    }

    /** 15 Shrawan 2082 */
    public function format(bool $devanagari = false): string
    {
        if ($devanagari) {
            return sprintf(
                '%s %s %s',
                self::toNepaliDigits((string) $this->day),
                NepaliCalendar::MONTH_NAMES_NP[$this->month - 1],
                self::toNepaliDigits((string) $this->year),
            );
        }

        return sprintf('%d %s %d', $this->day, NepaliCalendar::MONTH_NAMES_EN[$this->month - 1], $this->year);
    }

    public function monthName(bool $devanagari = false): string
    {
        return $devanagari
            ? NepaliCalendar::MONTH_NAMES_NP[$this->month - 1]
            : NepaliCalendar::MONTH_NAMES_EN[$this->month - 1];
    }

    /**
     * Nepali fiscal year label, e.g. "2081/82". The FY runs Shrawan 1 (month 4)
     * to the last day of Ashadh (month 3).
     */
    public function fiscalYear(): string
    {
        $start = $this->month >= 4 ? $this->year : $this->year - 1;

        return sprintf('%d/%02d', $start, ($start + 1) % 100);
    }

    public static function fiscalYearFor(DateTimeInterface|string|null $date): ?string
    {
        return self::fromAd($date)?->fiscalYear();
    }

    public static function toNepaliDigits(string $value): string
    {
        return strtr($value, array_combine(
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            NepaliCalendar::DIGITS_NP,
        ));
    }

    /**
     * @return array{bs:string, bs_formatted:string, bs_formatted_np:string}|null
     */
    public static function present(DateTimeInterface|string|null $date): ?array
    {
        $bs = self::fromAd($date);

        if ($bs === null) {
            return null;
        }

        return [
            'bs' => $bs->toDateString(),
            'bs_formatted' => $bs->format(),
            'bs_formatted_np' => $bs->format(true),
        ];
    }
}
