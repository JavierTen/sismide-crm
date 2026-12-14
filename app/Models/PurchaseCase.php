<?php

namespace App\Models;

use App\Traits\LogsModelActivity;
use App\Traits\TracksUpdatedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Caso: validación opcional del equipo sobre un ítem. El N° se escribe a mano
 * y se puede repetir (decisión del 2026-12-14). El emprendedor se toma del ítem.
 */
class PurchaseCase extends Model
{
    use LogsModelActivity, SoftDeletes, TracksUpdatedBy;

    public const OPEN   = 'open';
    public const CLOSED = 'closed';

    public const STATUSES = [
        self::OPEN   => 'Abierto',
        self::CLOSED => 'Cerrado',
    ];

    protected $fillable = [
        'number', 'purchase_item_id', 'buyer_id', 'request', 'solution',
        'budget_note', 'opened_at', 'closed_at', 'status', 'updated_by_id',
    ];

    protected $casts = [
        'opened_at' => 'date',
        'closed_at' => 'date',
    ];

    protected static function booted(): void
    {
        // Si se cierra sin fecha de cierre, se pone la de hoy (RF-26).
        static::saving(function (self $case) {
            if ($case->status === self::CLOSED && ! $case->closed_at) {
                $case->closed_at = today();
            }
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id')->withTrashed();
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(EntityContact::class, 'buyer_id')->withTrashed();
    }

    /** Comunicaciones / comentarios / observaciones, de la más reciente a la más antigua. */
    public function communications(): HasMany
    {
        return $this->hasMany(PurchaseCaseCommunication::class)->latest('created_at')->latest('id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }
}
