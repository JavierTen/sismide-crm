<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Historial de un ítem de compra. Solo se agregan filas: no se editan ni se
 * borran (RNF-03). Usuario y fecha los pone el servidor.
 */
class PurchaseItemHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['purchase_item_id', 'case_number', 'description', 'user_id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El historial de compras no se puede editar.'));
        static::deleting(fn () => throw new LogicException('El historial de compras no se puede borrar.'));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
