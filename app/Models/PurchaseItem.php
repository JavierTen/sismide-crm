<?php

namespace App\Models;

use App\Scopes\YearColumnScope;
use App\Traits\LogsModelActivity;
use App\Traits\TracksUpdatedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ítem de compra de un emprendedor: una fila de la Matriz de adquisición y
 * todo su recorrido en el Control General (comprador, estado, SOLPED, O.C,
 * entrega). El valor original se guarda al crear y no cambia (RN-04).
 */
class PurchaseItem extends Model
{
    use LogsModelActivity, SoftDeletes, TracksUpdatedBy;

    protected $fillable = [
        'entrepreneur_id', 'block',
        'specification', 'unit_id', 'unit_other', 'quantity', 'unit_price', 'transport_cost',
        'status_id', 'delivery_status_id', 'buyer_id', 'solped', 'purchase_order_id', 'migo',
        'po_amount', 'po_sent_at', 'supplier_id', 'delivery_address', 'location',
        'negotiated_delivery_date', 'supply_notes', 'purchasing_notes',
        'manager_notes', 'manager_notes_by_id', 'manager_notes_at',
        'updated_by_id',
    ];

    protected $casts = [
        'block'                    => 'integer',
        'quantity'                 => 'integer',
        'unit_price'               => 'decimal:2',
        'transport_cost'           => 'decimal:2',
        'original_quantity'        => 'integer',
        'original_unit_price'      => 'decimal:2',
        'original_transport_cost'  => 'decimal:2',
        'po_amount'                => 'decimal:2',
        'po_sent_at'               => 'date',
        'negotiated_delivery_date' => 'date',
        'manager_notes_at'         => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $item) {
            $item->original_specification  = $item->specification;
            $item->original_quantity       = $item->quantity;
            $item->original_unit_price     = $item->unit_price;
            $item->original_transport_cost = $item->transport_cost ?? 0;
            $item->status_id             ??= PurchaseCatalog::idFor(PurchaseCatalog::ITEM_STATUS, PurchaseCatalog::STATUS_PENDING);
            $item->created_by_id         ??= auth()->id();
        });

        // Al eliminar el ítem se eliminan sus casos (RN-18).
        static::deleting(function (self $item) {
            if (! $item->isForceDeleting()) {
                $item->cases()->get()->each->delete();
            }
        });
    }

    // ── Relaciones ─────────────────────────────────────────────────────────

    public function entrepreneur(): BelongsTo
    {
        return $this->belongsTo(Entrepreneur::class)->withoutGlobalScope(YearColumnScope::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(PurchaseCatalog::class, 'unit_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(PurchaseCatalog::class, 'status_id');
    }

    public function deliveryStatus(): BelongsTo
    {
        return $this->belongsTo(PurchaseCatalog::class, 'delivery_status_id');
    }

    /** Comprador / auxiliar de abastecimiento: actor (contacto) de una entidad. */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(EntityContact::class, 'buyer_id')->withTrashed();
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function managerNotesBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_notes_by_id')->withTrashed();
    }

    public function cases(): HasMany
    {
        return $this->hasMany(PurchaseCase::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(PurchaseItemHistory::class)->latest('created_at')->latest('id');
    }

    /** Hilo de observaciones del gestor, de la más reciente a la más antigua. */
    public function observations(): HasMany
    {
        return $this->hasMany(PurchaseItemObservation::class)->latest('created_at')->latest('id');
    }

    // ── Cálculos ───────────────────────────────────────────────────────────

    /** Presupuesto por ítem = (Cant × Valor unitario) + Transporte (RN-03). */
    public function getBudgetAttribute(): float
    {
        return static::budgetOf((int) $this->quantity, (float) $this->unit_price, (float) $this->transport_cost);
    }

    public function getOriginalBudgetAttribute(): float
    {
        return static::budgetOf((int) $this->original_quantity, (float) $this->original_unit_price, (float) $this->original_transport_cost);
    }

    public static function budgetOf(int $quantity, float $unitPrice, float $transport): float
    {
        return $quantity * $unitPrice + $transport;
    }

    /** Unidad para mostrar: con "Otro" se muestra lo que se escribió. */
    public function getUnitLabelAttribute(): ?string
    {
        return $this->unit?->code === PurchaseCatalog::UNIT_OTHER && filled($this->unit_other)
            ? "Otro: {$this->unit_other}"
            : $this->unit?->name;
    }

    public function hasStatus(string ...$codes): bool
    {
        return in_array($this->status?->code, $codes, true);
    }

    /** Entrega vencida: fecha negociada pasada y aún sin entregar. */
    public function isDeliveryOverdue(): bool
    {
        return $this->negotiated_delivery_date !== null
            && $this->negotiated_delivery_date->lt(today())
            && ! in_array($this->deliveryStatus?->code, [PurchaseCatalog::DELIVERY_DELIVERED, PurchaseCatalog::DELIVERY_NOT_PURCHASED], true);
    }
}
