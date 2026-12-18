<?php

namespace App\Actions\Billing;

use InvalidArgumentException;

final class BillingAmount
{
    public const MAX_MINOR_UNITS = 999999999999;

    public static function toMinorUnits(string $amount): int
    {
        if (preg_match('/\A(?<units>\d{1,10})(?:\.(?<fraction>\d{1,2}))?\z/', $amount, $matches) !== 1) {
            throw new InvalidArgumentException('Billing amounts must be non-negative with at most two decimal places.');
        }

        $minorUnits = ((int) $matches['units'] * 100)
            + (int) str_pad($matches['fraction'] ?? '', 2, '0');

        if ($minorUnits > self::MAX_MINOR_UNITS) {
            throw new InvalidArgumentException('Billing amount exceeds the supported range.');
        }

        return $minorUnits;
    }

    public static function fromMinorUnits(int $minorUnits): string
    {
        if ($minorUnits < 0 || $minorUnits > self::MAX_MINOR_UNITS) {
            throw new InvalidArgumentException('Billing amount exceeds the supported range.');
        }

        return sprintf('%d.%02d', intdiv($minorUnits, 100), $minorUnits % 100);
    }
}
