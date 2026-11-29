<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Orden de compra. Se genera fuera del sistema; aquí se registra su número.
 * Puede cubrir varios ítems, incluso de varios emprendedores, pero siempre de
 * un solo proveedor (RN-14).
 */
class PurchaseOrder extends Model
{
    protected $fillable = ['number', 'supplier_id'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }
}
