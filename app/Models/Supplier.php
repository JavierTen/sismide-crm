<?php

namespace App\Models;

use App\Traits\LogsModelActivity;
use App\Traits\TracksUpdatedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Proveedor del Módulo de Compras. Nombre único sin distinguir mayúsculas y no
 * se puede eliminar si tiene ítems (RN-15).
 */
class Supplier extends Model
{
    use LogsModelActivity, TracksUpdatedBy;

    protected $fillable = ['name', 'contact', 'location', 'region', 'updated_by_id'];

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /** Ítems asociados, incluidos los eliminados: la base de datos tampoco lo dejaría borrar. */
    public function itemsCount(): int
    {
        return $this->items()->withTrashed()->count() + $this->purchaseOrders()->count();
    }
}
