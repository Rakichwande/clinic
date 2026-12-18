<?php

namespace App\Actions\Pharmacy;

final class StockQuantity
{
    public const MAX_MILLIUNITS = 999_999_999_999;

    public static function toMilliunits(string $quantity): int
    {
        [$whole, $fraction] = array_pad(explode('.', $quantity, 2), 2, '0');

        return ((int) $whole * 1000) + (int) str_pad(substr($fraction, 0, 3), 3, '0');
    }

    public static function fromMilliunits(int $quantity): string
    {
        $absoluteQuantity = abs($quantity);
        $formatted = intdiv($absoluteQuantity, 1000).'.'.str_pad(
            (string) ($absoluteQuantity % 1000),
            3,
            '0',
            STR_PAD_LEFT,
        );

        return $quantity < 0 ? '-'.$formatted : $formatted;
    }
}
