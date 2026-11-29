<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Observación del gestor sobre un ítem. Es un hilo: solo se agregan
 * observaciones, no se editan ni se borran. Autor y fecha los pone el servidor.
 */
class PurchaseItemObservation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['purchase_item_id', 'body', 'user_id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Las observaciones del gestor no se pueden editar.'));
        static::deleting(fn () => throw new LogicException('Las observaciones del gestor no se pueden borrar.'));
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
