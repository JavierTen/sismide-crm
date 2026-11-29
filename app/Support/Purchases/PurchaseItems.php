<?php

namespace App\Support\Purchases;

use App\Models\EntityContact;
use App\Models\PurchaseCase;
use App\Models\PurchaseCatalog;
use App\Models\PurchaseItem;
use App\Models\PurchaseItemHistory;
use App\Models\PurchaseItemObservation;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones sobre los ítems de compra y sus casos. Cada cambio queda en el
 * historial del ítem con su valor anterior y nuevo (RN-05).
 */
class PurchaseItems
{
    /** Campos de la Matriz de adquisición: etiqueta y cómo se muestran en el historial. */
    private const MATRIX_FIELDS = [
        'specification'  => 'Especificación',
        'unit_id'        => 'Unidad de medida',
        'unit_other'     => 'Unidad (otra)',
        'quantity'       => 'Cantidad',
        'unit_price'     => 'Valor unitario',
        'transport_cost' => 'Transporte',
    ];

    /** Campos del seguimiento en el Control General. */
    private const TRACKING_FIELDS = [
        'buyer_id'                 => 'Comprador',
        'status_id'                => 'Estado',
        'solped'                   => '# SOLPED',
        'purchase_order_id'        => '# Orden de compra',
        'migo'                     => 'MIGO',
        'po_amount'                => 'Valor O.C incluido IVA',
        'po_sent_at'               => 'Fecha envío de O.C',
        'supplier_id'              => 'Proveedor',
        'delivery_address'         => 'Dirección de entrega',
        'location'                 => 'Ubicación',
        'negotiated_delivery_date' => 'Fecha de entrega negociada',
        'delivery_status_id'       => 'Estado de entrega',
        'supply_notes'             => 'Observ. área de abastecimiento',
        'purchasing_notes'         => 'Observ. del técnico de compras',
    ];

    // ── Matriz de adquisición ──────────────────────────────────────────────

    /** @param  array<string, mixed>  $data */
    public static function create(array $data): PurchaseItem
    {
        return DB::transaction(function () use ($data) {
            $item = PurchaseItem::create([
                'entrepreneur_id' => $data['entrepreneur_id'],
                'specification'   => trim($data['specification']),
                'unit_id'         => $data['unit_id'],
                'unit_other'      => static::unitOther($data),
                'quantity'        => (int) $data['quantity'],
                'unit_price'      => (float) $data['unit_price'],
                'transport_cost'  => (float) ($data['transport_cost'] ?? 0),
            ]);

            static::log($item, 'Ítem creado en la Matriz de adquisición');

            return $item;
        });
    }

    /** @param  array<string, mixed>  $data */
    public static function updateMatrix(PurchaseItem $item, array $data): void
    {
        DB::transaction(function () use ($item, $data) {
            $changes = static::applyChanges($item, [
                'specification'  => trim($data['specification']),
                'unit_id'        => (int) $data['unit_id'],
                'unit_other'     => static::unitOther($data),
                'quantity'       => (int) $data['quantity'],
                'unit_price'     => (float) $data['unit_price'],
                'transport_cost' => (float) ($data['transport_cost'] ?? 0),
            ], self::MATRIX_FIELDS);

            foreach ($changes as $change) {
                static::log($item, $change);
            }
        });
    }

    /** Lo escrito en "¿Cuál unidad?" solo se guarda si la unidad es "Otro". */
    private static function unitOther(array $data): ?string
    {
        $isOther = (int) ($data['unit_id'] ?? 0) === PurchaseCatalog::idFor(PurchaseCatalog::UNIT, PurchaseCatalog::UNIT_OTHER);

        return $isOther ? (trim((string) ($data['unit_other'] ?? '')) ?: null) : null;
    }

    /**
     * Quién puede escribir la observación de un ítem (decisión del 2026-11-29):
     * con writeAnyPurchaseObservation, en cualquier emprendedor; con
     * writePurchaseObservation, solo si es el gestor del emprendedor.
     */
    public static function canWriteObservation(PurchaseItem $item, ?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        return $user->can('writeAnyPurchaseObservation')
            || ($user->can('writePurchaseObservation') && $item->entrepreneur?->manager_id === $user->id);
    }

    /**
     * Agrega una observación del gestor al hilo del ítem, firmada por quien la
     * escribe y con fecha (RN-20). El ítem guarda la última, que es la que ven el
     * Control General y el Excel.
     */
    public static function addObservation(PurchaseItem $item, string $text): PurchaseItemObservation
    {
        $text = trim($text);

        return DB::transaction(function () use ($item, $text) {
            $observation = $item->observations()->create(['body' => $text, 'user_id' => auth()->id()]);

            $item->update([
                'manager_notes'       => $text,
                'manager_notes_by_id' => auth()->id(),
                'manager_notes_at'    => $observation->created_at,
            ]);

            static::log($item, 'Observación del gestor (' . (auth()->user()?->name ?? 'sistema') . '): ' . $text);

            return $observation;
        });
    }

    public static function delete(PurchaseItem $item): void
    {
        DB::transaction(function () use ($item) {
            foreach ($item->cases as $case) {
                static::log($item, "Caso N° {$case->number} eliminado junto con el ítem", $case->number);
            }

            static::log($item, 'Ítem eliminado');
            $item->delete();
        });
    }

    // ── Control General ────────────────────────────────────────────────────

    /**
     * Seguimiento del ítem. `po_number` es el número de la O.C: se registra una
     * sola vez con su proveedor y se reutiliza en los ítems que cubre.
     *
     * @param  array<string, mixed>  $data
     */
    public static function updateTracking(PurchaseItem $item, array $data): void
    {
        DB::transaction(function () use ($item, $data) {
            $previousOrderId = $item->purchase_order_id;
            $supplierId      = filled($data['supplier_id'] ?? null) ? (int) $data['supplier_id'] : null;
            $number          = trim((string) ($data['po_number'] ?? '')) ?: null;
            $solped          = trim((string) ($data['solped'] ?? '')) ?: null;

            if ($solped && static::solpedTaken($solped, $item->id)) {
                throw ValidationException::withMessages(['solped' => "La SOLPED {$solped} ya está en otro ítem."]);
            }

            $orderId = null;

            if ($number) {
                if (! $supplierId) {
                    throw ValidationException::withMessages(['supplier_id' => 'Escoge el proveedor de la O.C.']);
                }

                if ($message = static::purchaseOrderConflict($number, $supplierId, $item->id)) {
                    throw ValidationException::withMessages(['po_number' => $message]);
                }

                $order = PurchaseOrder::firstOrNew(['number' => $number]);
                $order->supplier_id = $supplierId;
                $order->save();
                $orderId = $order->id;
            }

            $changes = static::applyChanges($item, [
                'buyer_id'                 => filled($data['buyer_id'] ?? null) ? (int) $data['buyer_id'] : null,
                'status_id'                => (int) $data['status_id'],
                'solped'                   => $solped,
                'purchase_order_id'        => $orderId,
                'migo'                     => trim((string) ($data['migo'] ?? '')) ?: null,
                'po_amount'                => filled($data['po_amount'] ?? null) ? (float) $data['po_amount'] : null,
                'po_sent_at'               => $data['po_sent_at'] ?? null ?: null,
                'supplier_id'              => $supplierId,
                'delivery_address'         => trim((string) ($data['delivery_address'] ?? '')) ?: null,
                'location'                 => trim((string) ($data['location'] ?? '')) ?: null,
                'negotiated_delivery_date' => $data['negotiated_delivery_date'] ?? null ?: null,
                'delivery_status_id'       => filled($data['delivery_status_id'] ?? null) ? (int) $data['delivery_status_id'] : null,
                'supply_notes'             => trim((string) ($data['supply_notes'] ?? '')) ?: null,
                'purchasing_notes'         => trim((string) ($data['purchasing_notes'] ?? '')) ?: null,
            ], self::TRACKING_FIELDS);

            foreach ($changes as $change) {
                static::log($item, $change);
            }

            // La O.C anterior queda sin ítems: ya no existe.
            if ($previousOrderId && $previousOrderId !== $orderId
                && ! PurchaseItem::withTrashed()->where('purchase_order_id', $previousOrderId)->exists()) {
                PurchaseOrder::whereKey($previousOrderId)->delete();
            }
        });
    }

    public static function solpedTaken(string $solped, ?int $ignoreItemId = null): bool
    {
        return PurchaseItem::where('solped', $solped)->when($ignoreItemId, fn ($q) => $q->whereKeyNot($ignoreItemId))->exists();
    }

    /**
     * Una O.C puede repetirse con el mismo proveedor, nunca con otro (RN-14).
     * Devuelve el mensaje del conflicto, o null si no lo hay.
     */
    public static function purchaseOrderConflict(?string $number, ?int $supplierId, ?int $ignoreItemId = null): ?string
    {
        $number = trim((string) $number);

        if ($number === '' || ! $supplierId) {
            return null;
        }

        $order = PurchaseOrder::with('supplier')->where('number', $number)->first();

        if (! $order || $order->supplier_id === $supplierId) {
            return null;
        }

        $usedByOthers = PurchaseItem::where('purchase_order_id', $order->id)
            ->when($ignoreItemId, fn ($q) => $q->whereKeyNot($ignoreItemId))
            ->exists();

        return $usedByOthers
            ? "La O.C {$number} ya está asociada al proveedor {$order->supplier?->name}. Una O.C no puede tener varios proveedores."
            : null;
    }

    /** Suma de los ítems de la misma O.C, para compararla con el documento de la orden. */
    public static function purchaseOrderTotal(?int $purchaseOrderId): ?float
    {
        return $purchaseOrderId
            ? (float) PurchaseItem::where('purchase_order_id', $purchaseOrderId)->sum('po_amount')
            : null;
    }

    // ── Casos ──────────────────────────────────────────────────────────────

    /**
     * Guarda el caso. `new_communication` se agrega al historial de
     * comunicaciones del caso con autor y fecha; las anteriores no cambian.
     *
     * @param  array<string, mixed>  $data
     */
    public static function saveCase(?PurchaseCase $case, array $data): PurchaseCase
    {
        return DB::transaction(function () use ($case, $data) {
            $isNew     = $case === null;
            $case    ??= new PurchaseCase();
            $wasStatus = $case->status;

            $case->fill([
                'number'           => trim((string) $data['number']),
                'purchase_item_id' => (int) $data['purchase_item_id'],
                'buyer_id'         => filled($data['buyer_id'] ?? null) ? (int) $data['buyer_id'] : null,
                'request'          => $data['request'] ?? null,
                'solution'         => $data['solution'] ?? null,
                'budget_note'      => $data['budget_note'] ?? null,
                'opened_at'        => $data['opened_at'],
                'closed_at'        => $data['closed_at'] ?? null ?: null,
                'status'           => $data['status'] ?? PurchaseCase::OPEN,
            ]);
            $changed = $isNew || $case->isDirty();
            $case->save();

            $item = PurchaseItem::withTrashed()->find($case->purchase_item_id);

            if ($changed) {
                $text = $isNew
                    ? "Caso N° {$case->number} agregado"
                    : "Caso N° {$case->number} editado" . ($wasStatus !== $case->status ? ' (' . mb_strtolower($case->status_label) . ')' : '');

                static::log($item, $text, $case->number);
            }

            $communication = trim((string) ($data['new_communication'] ?? ''));

            if ($communication !== '') {
                $case->communications()->create(['body' => $communication, 'user_id' => auth()->id()]);
                static::log($item, "Comunicación en el caso N° {$case->number} (" . (auth()->user()?->name ?? 'sistema') . '): ' . $communication, $case->number);
            }

            return $case;
        });
    }

    public static function deleteCase(PurchaseCase $case): void
    {
        DB::transaction(function () use ($case) {
            static::log($case->item, "Caso N° {$case->number} eliminado", $case->number);
            $case->delete();
        });
    }

    public static function caseNumberTaken(string $number, ?int $ignoreCaseId = null): bool
    {
        return PurchaseCase::where('number', trim($number))->when($ignoreCaseId, fn ($q) => $q->whereKeyNot($ignoreCaseId))->exists();
    }

    // ── Historial ──────────────────────────────────────────────────────────

    public static function log(PurchaseItem $item, string $description, ?string $caseNumber = null): void
    {
        PurchaseItemHistory::create([
            'purchase_item_id' => $item->id,
            'case_number'      => $caseNumber,
            'description'      => $description,
            'user_id'          => auth()->id(),
        ]);
    }

    /**
     * Aplica los valores nuevos y devuelve los cambios en texto:
     * "Estado: PENDIENTE → EN COTIZACIÓN".
     *
     * @param  array<string, mixed>  $values
     * @param  array<string, string>  $labels
     * @return array<int, string>
     */
    private static function applyChanges(PurchaseItem $item, array $values, array $labels): array
    {
        $changes = [];

        foreach ($values as $field => $new) {
            $old = $item->getAttribute($field);

            if (static::same($old, $new)) {
                continue;
            }

            $changes[] = $labels[$field] . ': ' . static::display($field, $old) . ' → ' . static::display($field, $new);
            $item->setAttribute($field, $new);
        }

        if ($changes !== []) {
            $item->save();
        }

        return $changes;
    }

    private static function same(mixed $old, mixed $new): bool
    {
        if ($old instanceof CarbonInterface) {
            $old = $old->format('Y-m-d');
        }

        if (is_numeric($old) && is_numeric($new)) {
            return abs((float) $old - (float) $new) < 0.005;
        }

        return (string) ($old ?? '') === (string) ($new ?? '');
    }

    private static function display(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field) {
            'unit_price', 'transport_cost', 'po_amount' => Money::format($value),
            'unit_id', 'status_id', 'delivery_status_id' => PurchaseCatalog::whereKey($value)->value('name') ?? '—',
            'buyer_id'          => EntityContact::withTrashed()->whereKey($value)->value('name') ?? '—',
            'supplier_id'       => Supplier::whereKey($value)->value('name') ?? '—',
            'purchase_order_id' => PurchaseOrder::whereKey($value)->value('number') ?? '—',
            'po_sent_at', 'negotiated_delivery_date' => \Illuminate\Support\Carbon::parse($value)->format('d/m/Y'),
            default             => (string) $value,
        };
    }
}
