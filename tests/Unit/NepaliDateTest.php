<?php

declare(strict_types=1);

use App\Core\Support\NepaliCalendar;
use App\Core\Support\NepaliDate;

/**
 * Baishakh 1 (Nepali New Year) anchors. Each one validates the cumulative day
 * count of every preceding year in the table, so a single wrong month length
 * breaks every anchor after it.
 */
dataset('new_year_anchors', [
    [2000, '1943-04-14'],
    [2070, '2013-04-14'],
    [2071, '2014-04-14'],
    [2072, '2015-04-14'],
    [2073, '2016-04-13'],
    [2074, '2017-04-14'],
    [2075, '2018-04-14'],
    [2076, '2019-04-14'],
    [2077, '2020-04-13'],
    [2078, '2021-04-14'],
    [2079, '2022-04-14'],
    [2080, '2023-04-14'],
    [2081, '2024-04-13'],
    [2082, '2025-04-14'],
]);

it('maps Baishakh 1 to the known Gregorian new year', function (int $bsYear, string $adDate): void {
    expect((new NepaliDate($bsYear, 1, 1))->toAd()->toDateString())->toBe($adDate);
    expect(NepaliDate::fromAd($adDate)?->toDateString())->toBe(sprintf('%04d-01-01', $bsYear));
})->with('new_year_anchors');

it('keeps every calendar year at 365 or 366 days', function (): void {
    foreach (NepaliCalendar::MONTHS as $year => $months) {
        expect(count($months))->toBe(12, "BS {$year} must have 12 months");
        expect(array_sum($months))->toBeIn([365, 366], "BS {$year} has an impossible day count");

        foreach ($months as $index => $days) {
            expect($days)->toBeGreaterThanOrEqual(29)->toBeLessThanOrEqual(32);
        }
    }
});

it('round-trips every day of a full BS year', function (): void {
    $bs = new NepaliDate(2081, 1, 1);
    $ad = $bs->toAd();

    for ($i = 0; $i < 366; $i++) {
        $current = $ad->addDays($i);
        $converted = NepaliDate::fromAd($current);

        expect($converted)->not->toBeNull();
        expect($converted->toAd()->toDateString())->toBe($current->toDateString());
    }
});

it('formats BS dates in roman and devanagari', function (): void {
    $bs = NepaliDate::fromAd('2024-08-17');

    expect($bs->toDateString())->toBe('2081-05-01');
    expect($bs->format())->toBe('1 Bhadra 2081');
    expect($bs->format(true))->toBe('१ भदौ २०८१');
});

it('derives the Nepali fiscal year from Shrawan 1', function (): void {
    // Ashadh 31, 2081 -> still FY 2080/81
    expect(NepaliDate::fiscalYearFor('2024-07-15'))->toBe('2080/81');
    // Shrawan 1, 2081 -> FY 2081/82
    expect(NepaliDate::fiscalYearFor('2024-07-16'))->toBe('2081/82');
});

it('returns null outside the published calendar range', function (): void {
    expect(NepaliDate::fromAd('1900-01-01'))->toBeNull();
    expect(NepaliDate::fromAd(null))->toBeNull();
});
