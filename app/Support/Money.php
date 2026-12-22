<?php

namespace App\Support;

class Money
{
    /** "118.44" -> 11844. Input must already be validated as a plain decimal. */
    public static function toMinor(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', trim($value), 2), 2, '');

        return (int) $whole * 100 + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    /** Dollar cents × poisha-per-dollar, rounded to the nearest poisha. */
    public static function cost(int $dollarCents, int $rate): int
    {
        return intdiv($dollarCents * $rate + 50, 100);
    }

    public static function format(int $minor): string
    {
        return ($minor < 0 ? '-' : '') . number_format(intdiv(abs($minor), 100)) . '.' . sprintf('%02d', abs($minor) % 100);
    }

    public static function plain(?int $minor): string
    {
        return $minor === null ? '' : sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    public static function taka(int $minor): string
    {
        return '৳' . self::format($minor);
    }

    public static function usd(int $cents): string
    {
        return '$' . self::format($cents);
    }
}
