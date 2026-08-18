<?php

declare(strict_types=1);

use App\Core\Support\AreaConverter;
use App\Enums\AreaUnit;

it('converts hill units to square feet', function (): void {
    expect(AreaConverter::toSqft(1, AreaUnit::Ropani))->toBe(5476.0);
    expect(AreaConverter::toSqft(1, 'aana'))->toBe(342.25);
    expect(AreaConverter::toSqft(4, 'aana'))->toBe(1369.0);
    expect(AreaConverter::toSqft(16, 'aana'))->toBe(5476.0);
});

it('converts terai units to square feet', function (): void {
    expect(AreaConverter::toSqft(1, AreaUnit::Bigha))->toBe(72900.0);
    expect(AreaConverter::toSqft(1, 'kattha'))->toBe(3645.0);
    expect(AreaConverter::toSqft(20, 'dhur'))->toBe(3645.0);
});

it('keeps the sub-unit ratios exact', function (): void {
    expect(AreaConverter::convert(1, 'ropani', 'aana'))->toBe(16.0);
    expect(AreaConverter::convert(1, 'aana', 'paisa'))->toBe(4.0);
    expect(AreaConverter::convert(1, 'paisa', 'daam'))->toBe(4.0);
    expect(AreaConverter::convert(1, 'bigha', 'kattha'))->toBe(20.0);
    expect(AreaConverter::convert(1, 'kattha', 'dhur'))->toBe(20.0);
    expect(AreaConverter::convert(1, 'bigha', 'ropani'))->toBe(13.3126);
});

it('breaks square feet into a hill quote', function (): void {
    // 1 ropani 4 aana 2 paisa
    $sqft = 5476 + (4 * 342.25) + (2 * 85.5625);

    expect(AreaConverter::hillBreakdown($sqft))->toBe([
        'ropani' => 1,
        'aana' => 4,
        'paisa' => 2,
        'daam' => 0.0,
    ]);

    expect(AreaConverter::format($sqft, 'hill'))->toBe('1-4-2-0 ropani-aana-paisa-daam');
});

it('breaks square feet into a terai quote', function (): void {
    $sqft = 72900 + (5 * 3645) + (10 * 182.25);

    expect(AreaConverter::teraiBreakdown($sqft))->toBe([
        'bigha' => 1,
        'kattha' => 5,
        'dhur' => 10.0,
    ]);

    expect(AreaConverter::format($sqft, 'terai'))->toBe('1-5-10 bigha-kattha-dhur');
});

it('formats apartment areas in square feet', function (): void {
    expect(AreaConverter::format(1250.5))->toBe('1,250.50 sq. ft.');
    expect(AreaConverter::format(null))->toBeNull();
});
