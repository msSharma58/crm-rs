<?php

declare(strict_types=1);

use App\Core\Support\NepaliPhone;

it('normalises every common Nepali mobile format to one E.164 value', function (string $input): void {
    expect(NepaliPhone::normalize($input))->toBe('+9779841234567');
})->with([
    '9841234567',
    '098-41234567',
    '+977 9841234567',
    '+977-9841-234567',
    '00977 9841234567',
    '977 9841234567',
    ' 9841 234 567 ',
]);

it('normalises landline numbers with trunk and area codes', function (): void {
    expect(NepaliPhone::normalize('01-4444444'))->toBe('+97714444444');
    expect(NepaliPhone::normalize('071-540123'))->toBe('+97771540123');
});

it('keeps foreign numbers for NRN buyers', function (): void {
    expect(NepaliPhone::normalize('+971 50 123 4567'))->toBe('+971501234567');
    expect(NepaliPhone::normalize('001 415 555 0123'))->toBe('+14155550123');
});

it('rejects junk input', function (?string $input): void {
    expect(NepaliPhone::normalize($input))->toBeNull();
})->with([null, '', 'unknown', '123', '12345', '+1 555']);

it('detects mobile numbers for SMS and WhatsApp routing', function (): void {
    expect(NepaliPhone::isMobile('9841234567'))->toBeTrue();
    expect(NepaliPhone::isMobile('9741234567'))->toBeTrue();
    expect(NepaliPhone::isMobile('01-4444444'))->toBeFalse();
    expect(NepaliPhone::isMobile('+971501234567'))->toBeFalse();
});

it('produces gateway and display formats', function (): void {
    expect(NepaliPhone::toDialable('9841234567'))->toBe('9779841234567');
    expect(NepaliPhone::forDisplay('9841234567'))->toBe('+977 9841-234567');
    expect(NepaliPhone::forDisplay('01-4444444'))->toBe('+977 14444444');
});
