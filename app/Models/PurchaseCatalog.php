<?php

namespace App\Models;

use App\Traits\LogsModelActivity;
use App\Traits\TracksUpdatedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Catálogos del Módulo de Compras: estados del ítem, estados de entrega,
 * unidades de medida y centros de acopio. Los valores con `code` los usa la
 * lógica del módulo: se puede cambiar su nombre, pero no eliminarlos.
 */
class PurchaseCatalog extends Model
{
    use LogsModelActivity, TracksUpdatedBy;

    public const ITEM_STATUS       = 'item_status';
    public const DELIVERY_STATUS   = 'delivery_status';
    public const UNIT              = 'unit';
    public const COLLECTION_CENTER = 'collection_center';

    public const TYPES = [
        self::ITEM_STATUS       => 'Estado del ítem',
        self::DELIVERY_STATUS   => 'Estado de entrega',
        self::UNIT              => 'Unidad de medida',
        self::COLLECTION_CENTER => 'Centro de acopio',
    ];

    // Estados del ítem que usa la lógica del módulo
    public const STATUS_PENDING         = 'pending';
    public const STATUS_PURCHASED       = 'purchased';
    public const STATUS_NOT_PURCHASED   = 'not_purchased';
    public const STATUS_BUDGET_COMPLETE = 'budget_complete';
    public const STATUS_BUDGET_EXCEEDED = 'budget_exceeded';

    /** Estados de un ítem que no se va a comprar: no cuenta en el presupuesto en ítems. */
    public const NOT_BOUGHT_STATUSES = [self::STATUS_NOT_PURCHASED, self::STATUS_BUDGET_EXCEEDED];

    /** Estados con los que un ítem se considera terminado (RN-16). */
    public const FINISHED_STATUSES = [self::STATUS_PURCHASED, self::STATUS_NOT_PURCHASED, self::STATUS_BUDGET_COMPLETE, self::STATUS_BUDGET_EXCEEDED];

    /** Unidad de medida "Otro": se escribe cuál es. */
    public const UNIT_OTHER = 'other';

    // Estados de entrega que usa la lógica del módulo
    public const DELIVERY_PENDING       = 'pending_delivery';
    public const DELIVERY_WAREHOUSE     = 'in_warehouse';
    public const DELIVERY_DELIVERED     = 'delivered';
    public const DELIVERY_NOT_PURCHASED = 'not_purchased';

    protected $fillable = ['type', 'code', 'name', 'sort', 'is_active', 'updated_by_id'];

    protected $casts = [
        'sort'      => 'integer',
        'is_active' => 'boolean',
    ];

    /** @var array<string, int|null> */
    private static array $codeIds = [];

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type)->orderBy('sort')->orderBy('name');
    }

    /**
     * Opciones activas de un catálogo, más la opción ya guardada aunque se haya
     * desactivado después (para que un registro antiguo siga mostrándose bien).
     *
     * @return array<int, string>
     */
    public static function options(string $type, ?int $keep = null): array
    {
        return static::ofType($type)
            ->where(fn (Builder $q) => $q->where('is_active', true)->when($keep, fn ($q) => $q->orWhere('id', $keep)))
            ->pluck('name', 'id')
            ->all();
    }

    public static function idFor(string $type, string $code): ?int
    {
        return static::$codeIds["{$type}.{$code}"] ??= static::where('type', $type)->where('code', $code)->value('id');
    }

    public function isSystem(): bool
    {
        return filled($this->code);
    }
}
