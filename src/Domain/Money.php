<?php

declare(strict_types=1);

namespace App\Domain;

use InvalidArgumentException;
use RuntimeException;

final class Money
{
    private const MAX_MINOR_UNITS = 999999999999;

    public static function toMinorUnits(string $amount): int
    {
        self::ensureSupportedPlatform();

        if (!preg_match(
            '/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/',
            $amount
        )) {
            throw new InvalidArgumentException(
                'Invalid monetary amount.'
            );
        }

        $parts = explode('.', $amount, 2);

        $whole = (int) $parts[0];

        $fraction = str_pad(
            $parts[1] ?? '',
            2,
            '0',
            STR_PAD_RIGHT
        );

        return $whole * 100 + (int) $fraction;
    }

    public static function toDecimal(int $amount): string
    {
        self::ensureSupportedPlatform();

        if (
            $amount < 0 ||
            $amount > self::MAX_MINOR_UNITS
        ) {
            throw new InvalidArgumentException(
                'Monetary amount is outside the supported range.'
            );
        }

        return sprintf(
            '%d.%02d',
            intdiv($amount, 100),
            $amount % 100
        );
    }

    private static function ensureSupportedPlatform(): void
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException(
                'A 64-bit PHP environment is required.'
            );
        }
    }
}