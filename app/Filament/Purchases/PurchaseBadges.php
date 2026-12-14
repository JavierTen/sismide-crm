<?php

namespace App\Filament\Purchases;

use App\Models\PurchaseCatalog;

/**
 * Colores de los estados. Usan colores propios (amarillo, azul, verde) y no el
 * de la marca, para no confundirse con ella.
 */
class PurchaseBadges
{
    public static function status(?string $code): string
    {
        return match ($code) {
            'quoting'                                   => 'warning',
            'quote_approved', 'pending_solped', 'pending_po' => 'info',
            PurchaseCatalog::STATUS_PURCHASED           => 'primary',
            PurchaseCatalog::STATUS_BUDGET_COMPLETE     => 'success',
            PurchaseCatalog::STATUS_BUDGET_EXCEEDED     => 'danger',
            default                                     => 'gray',
        };
    }

    public static function delivery(?string $code): string
    {
        return match ($code) {
            PurchaseCatalog::DELIVERY_PENDING   => 'warning',
            PurchaseCatalog::DELIVERY_WAREHOUSE => 'info',
            PurchaseCatalog::DELIVERY_DELIVERED => 'success',
            default                             => 'gray',
        };
    }
}
