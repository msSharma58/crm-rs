<?php

declare(strict_types=1);

use App\Core\Support\Money;

it('groups digits in the lakh-crore system', function (): void {
    expect(Money::group(1000))->toBe('1,000.00');
    expect(Money::group(100000))->toBe('1,00,000.00');
    expect(Money::group(12345678))->toBe('1,23,45,678.00');
    expect(Money::group(1500000000))->toBe('1,50,00,00,000.00');
    expect(Money::group(-250000, 0))->toBe('-2,50,000');
});

it('formats NPR with the Rs. prefix', function (): void {
    expect(Money::format(15000000))->toBe('Rs. 1,50,00,000.00');
    expect(Money::format(1200, 'USD'))->toBe('USD 1,200.00');
});

it('shortens amounts using crore and lakh', function (): void {
    expect(Money::short(15000000))->toBe('Rs. 1.5 Cr');
    expect(Money::short(500000))->toBe('Rs. 5 L');
    expect(Money::short(45000))->toBe('Rs. 45 K');
    expect(Money::short(750))->toBe('Rs. 750');
});

it('writes receipt amounts in words', function (): void {
    expect(Money::inWords(500000))->toBe('Rupees Five Lakh Only');
    expect(Money::inWords(12345678))->toBe('Rupees One Crore Twenty Three Lakh Forty Five Thousand Six Hundred Seventy Eight Only');
    expect(Money::inWords(1500.50))->toBe('Rupees One Thousand Five Hundred and Fifty Paisa Only');
    expect(Money::inWords(0))->toBe('Rupees Zero Only');
});
