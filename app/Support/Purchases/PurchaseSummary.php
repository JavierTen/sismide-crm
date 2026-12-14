<?php

namespace App\Support\Purchases;

use App\Models\Entrepreneur;
use App\Models\PurchaseCatalog;
use App\Models\PurchaseItem;
use App\Models\PurchaseProgram;
use App\Support\YearContext;
use Illuminate\Support\Collection;

/**
 * Cálculos del Módulo de Compras (sección 7 del documento). Todo sale de los
 * ítems y del presupuesto de su tipo; nada se guarda a mano (RNF-05), así la
 * Matriz, el Control y el Excel muestran siempre los mismos valores.
 */
class PurchaseSummary
{
    /**
     * Resumen de un emprendedor.
     *
     * @param  Collection<int, PurchaseItem>  $items  ítems del emprendedor, con su estado
     * @return array{authorized: float, in_items: float, total: float, pending: float, over: float, advance: float, excess: float, closed: bool, condition: string}
     */
    public static function forEntrepreneur(?float $authorized, Collection $items): array
    {
        $authorized = (float) $authorized;

        // Presupuesto en ítems: sin los que no se van a comprar (NO SE COMPRA, PRESUPUESTO EXCEDIDO).
        $inItems = $items->reject(fn (PurchaseItem $i) => $i->hasStatus(...PurchaseCatalog::NOT_BOUGHT_STATUSES))->sum(fn (PurchaseItem $i) => $i->budget);
        $total   = (float) $items->sum(fn (PurchaseItem $i) => (float) $i->po_amount);

        // RN-16: cerrado si se acaba el presupuesto o todos los ítems están terminados.
        $allFinished = $items->isNotEmpty() && $items->every(fn (PurchaseItem $i) => $i->hasStatus(...PurchaseCatalog::FINISHED_STATUSES));
        $closed      = ($authorized > 0 && $total >= $authorized) || $allFinished;

        return [
            'authorized' => $authorized,
            'in_items'   => (float) $inItems,
            'total'      => $total,
            'pending'    => max($authorized - $total, 0),
            'over'       => max($total - $authorized, 0),
            'advance'    => $authorized > 0 ? $total / $authorized : 0.0,
            'excess'     => max($inItems - $authorized, 0),
            'closed'     => $closed,
            'condition'  => $closed ? 'Cerrado' : 'Abierto',
        ];
    }

    public static function forModel(Entrepreneur $e): array
    {
        return static::forEntrepreneur(
            PurchaseEntrepreneurs::budget($e),
            $e->purchaseItems()->with('status')->get(),
        );
    }

    /**
     * Lo comprometido en un año: cada habilitado por el presupuesto de su tipo,
     * frente al total del programa.
     *
     * @return array{individual: int, associative: int, untyped: int, committed: float, total: float, over: float}
     */
    public static function commitment(PurchaseProgram $program): array
    {
        $types     = PurchaseEntrepreneurs::ofYear($program->year)->countBy(fn (Entrepreneur $e) => PurchaseEntrepreneurs::type($e) ?? 'untyped');
        $committed = collect(PurchaseProgram::BUDGET_BY_TYPE)->keys()->sum(fn (string $type) => $types->get($type, 0) * $program->budgetFor($type));

        return [
            'individual'  => $types->get('individual', 0),
            'associative' => $types->get('associative', 0),
            'untyped'     => $types->get('untyped', 0),
            'committed'   => (float) $committed,
            'total'       => (float) $program->total_budget,
            'over'        => max($committed - (float) $program->total_budget, 0),
        ];
    }

    /**
     * Resumen general del programa (Control General → Resumen general).
     *
     * @param  Collection<int, Entrepreneur>  $entrepreneurs  habilitados, con sus ítems
     */
    public static function program(Collection $entrepreneurs): array
    {
        $rows = $entrepreneurs->map(fn (Entrepreneur $e) => [
            'entrepreneur' => $e,
            'profile'      => PurchaseEntrepreneurs::profile($e),
            ...static::forEntrepreneur(PurchaseEntrepreneurs::budget($e), $e->purchaseItems),
        ]);

        $approved = (float) $rows->sum('authorized');
        $total    = (float) $rows->sum('total');

        $byCity = $rows->groupBy(fn ($r) => $r['profile']['city'])
            ->map(fn ($group, $city) => [
                'city'   => $city,
                'amount' => (float) $group->sum('authorized'),
                'share'  => $approved > 0 ? $group->sum('authorized') / $approved : 0.0,
            ])
            ->sortByDesc('amount')
            ->values();

        $items = $entrepreneurs->flatMap->purchaseItems;

        $deliveries = collect([
            PurchaseCatalog::DELIVERY_PENDING       => 'Pend. por entrega',
            PurchaseCatalog::DELIVERY_WAREHOUSE     => 'En bodega',
            PurchaseCatalog::DELIVERY_DELIVERED     => 'Entregado en municipio',
            PurchaseCatalog::DELIVERY_NOT_PURCHASED => 'No se compra',
        ])->map(fn ($label, $code) => [
            'code'  => $code,
            'label' => $label,
            'count' => $items->filter(fn (PurchaseItem $i) => $i->deliveryStatus?->code === $code)->count(),
        ])->values();

        return [
            'program'    => PurchaseProgram::totalFor(YearContext::effectiveYear()),
            'approved'   => $approved,
            'total'      => $total,
            'pending'    => (float) $rows->sum('pending'),
            'advance'    => $approved > 0 ? $total / $approved : 0.0,
            'by_city'    => $byCity,
            'deliveries' => $deliveries,
            'alerts'     => static::alerts($rows),
            'rows'       => $rows,
        ];
    }

    /**
     * Alertas: sobre ejecución, ítems que superan el presupuesto y entregas vencidas.
     *
     * @return array<int, array{title: string, body: string, entrepreneur_id: int}>
     */
    public static function alerts(Collection $rows): array
    {
        $alerts = [];

        foreach ($rows as $r) {
            $business = $r['profile']['business'];
            $id       = $r['entrepreneur']->id;

            if ($r['over'] > 0) {
                $alerts[] = ['title' => "{$business} · sobre ejecución", 'entrepreneur_id' => $id,
                    'body' => 'Total compra ' . Money::format($r['total']) . ' frente a ' . Money::format($r['authorized']) . ' autorizado (+' . Money::format($r['over']) . ').'];
            }

            if ($r['excess'] > 0) {
                $alerts[] = ['title' => "{$business} · ítems superan el presupuesto", 'entrepreneur_id' => $id,
                    'body' => 'Ítems por ' . Money::format($r['in_items']) . ' frente a ' . Money::format($r['authorized']) . ' autorizado.'];
            }

            foreach ($r['entrepreneur']->purchaseItems as $item) {
                if ($item->isDeliveryOverdue()) {
                    $alerts[] = ['title' => "{$business} · entrega vencida", 'entrepreneur_id' => $id,
                        'body' => "Ítem {$item->id}: fecha negociada " . $item->negotiated_delivery_date->format('d/m/Y') . '.'];
                }
            }
        }

        return $alerts;
    }
}
