<?php

namespace App\Support;

use Illuminate\Support\Number;

final class Currency
{
    public const CODE = 'INR';

    public const SYMBOL = '₹';

    public const LOCALE = 'en_IN';

    /**
     * Format a monetary amount using the Indian Rupee (INR) numbering system (e.g. ₹12,34,567.89).
     */
    public static function format(int|float|string $amount, bool $withSymbol = true, int $decimals = 2): string
    {
        $numericAmount = round((float) $amount, $decimals);

        if (abs($numericAmount) < (10 ** (-$decimals)) / 2) {
            $numericAmount = 0.0;
        }

        if ($withSymbol && extension_loaded('intl')) {
            $code = self::configValue('stockify.currency.code', self::CODE);
            $locale = self::configValue('stockify.currency.locale', self::LOCALE);
            $formatted = Number::currency($numericAmount, in: $code, locale: $locale, precision: $decimals);

            if ($formatted !== false) {
                return $formatted;
            }
        }

        return self::formatIndianNumbering($numericAmount, $withSymbol, $decimals);
    }

    /**
     * Format a number using Indian lakh/crore digit grouping without requiring intl.
     */
    public static function formatIndianNumbering(float $amount, bool $withSymbol = true, int $decimals = 2): string
    {
        $isNegative = $amount < 0;
        $absolute = abs($amount);
        $fixed = number_format($absolute, $decimals, '.', '');
        [$integerPart, $decimalPart] = array_pad(explode('.', $fixed, 2), 2, '');

        $groupedInteger = self::groupIndianDigits($integerPart);
        $formattedNumber = $decimals > 0 ? $groupedInteger.'.'.$decimalPart : $groupedInteger;
        $symbol = self::configValue('stockify.currency.symbol', self::SYMBOL);
        $prefix = ($isNegative ? '-' : '').($withSymbol ? $symbol : '');

        return $prefix.$formattedNumber;
    }

    /**
     * Resolve a configuration string safely even when the Laravel container is not booted.
     */
    private static function configValue(string $key, string $default): string
    {
        if (function_exists('app') && app()->bound('config')) {
            return (string) config($key, $default);
        }

        return $default;
    }

    /**
     * Group integer digits according to the Indian numbering system (last 3 digits, then groups of 2).
     */
    private static function groupIndianDigits(string $digits): string
    {
        if (strlen($digits) <= 3) {
            return $digits;
        }

        $lastThree = substr($digits, -3);
        $remaining = substr($digits, 0, -3);
        $remainingGrouped = implode(',', str_split(strrev($remaining), 2));

        return strrev($remainingGrouped).','.$lastThree;
    }
}
