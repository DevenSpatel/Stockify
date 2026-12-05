<?php

namespace App;

enum StockTransactionType: string
{
    case StockIn = 'stock_in';
    case StockOut = 'stock_out';

    /**
     * Return a human-readable label for the stock movement type.
     */
    public function label(): string
    {
        return match ($this) {
            self::StockIn => 'Stock In',
            self::StockOut => 'Stock Out',
        };
    }
}
