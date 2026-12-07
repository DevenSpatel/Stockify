<?php

use App\Support\Currency;

test('formats amounts using the Indian Rupee numbering system', function () {
    expect(Currency::format(0))->toBe('₹0.00')
        ->and(Currency::format(4.25))->toBe('₹4.25')
        ->and(Currency::format(999.99))->toBe('₹999.99')
        ->and(Currency::format(1000))->toBe('₹1,000.00')
        ->and(Currency::format(12345.6))->toBe('₹12,345.60')
        ->and(Currency::format(123456.78))->toBe('₹1,23,456.78')
        ->and(Currency::format(1234567.89))->toBe('₹12,34,567.89')
        ->and(Currency::format(12345678.9))->toBe('₹1,23,45,678.90')
        ->and(Currency::format(-123456.78))->toBe('-₹1,23,456.78')
        ->and(Currency::format(-0.001))->toBe('₹0.00')
        ->and(Currency::format('250000.50'))->toBe('₹2,50,000.50');
});

test('fallback Indian numbering formatter matches intl output with and without symbol', function () {
    expect(Currency::formatIndianNumbering(0))->toBe('₹0.00')
        ->and(Currency::formatIndianNumbering(1234567.89))->toBe('₹12,34,567.89')
        ->and(Currency::formatIndianNumbering(-123456.78))->toBe('-₹1,23,456.78')
        ->and(Currency::format(1234567.89, withSymbol: false))->toBe('12,34,567.89');
});
