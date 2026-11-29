<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Comunicación / comentario / observación de un caso. Es un historial: solo se
 * agregan, no se editan ni se borran. Autor y fecha los pone el servidor.
 */
class PurchaseCaseCommunication extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['purchase_case_id', 'body', 'user_id'];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Las comunicaciones del caso no se pueden editar.'));
        static::deleting(fn () => throw new LogicException('Las comunicaciones del caso no se pueden borrar.'));
    }

    public function purchaseCase(): BelongsTo
    {
        return $this->belongsTo(PurchaseCase::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** "29/11/2026 10:20 a. m. · Nombre: texto", para el Excel. */
    public function asLine(): string
    {
        return $this->created_at?->format('d/m/Y h:i a') . ' · ' . ($this->user?->name ?? 'Sistema') . ': ' . $this->body;
    }
}
