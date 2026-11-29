<?php

namespace App\Support\Purchases;

/**
 * Formato de pesos del módulo: $10.000.000 (RNF-06).
 */
class Money
{
    public static function format(float|int|string|null $value): string
    {
        return '$' . number_format((float) $value, 0, ',', '.');
    }

    public static function percent(float $ratio): string
    {
        return number_format($ratio * 100, 1, ',', '.') . '%';
    }
}
