<?php

namespace App\Exports;

use App\Models\Entrepreneur;
use App\Models\PurchaseCase;
use App\Models\PurchaseItem;
use App\Support\Purchases\PurchaseEntrepreneurs;
use App\Support\Purchases\PurchaseSummary;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * Excel del Módulo de Compras, con los nombres de columna del Excel original
 * para que el equipo los reconozca (RNF-11).
 *
 * - Matriz: Matriz de Compras + Casos.
 * - Control General: Matriz de Compras + Resumen pptal + Casos.
 */
class PurchasesExport implements WithMultipleSheets
{
    public const MATRIX  = 'matrix';
    public const CONTROL = 'control';

    /** @var Collection<int, Entrepreneur> */
    private Collection $entrepreneurs;

    public function __construct(private readonly string $type)
    {
        $this->entrepreneurs = PurchaseEntrepreneurs::all()->load([
            'purchaseItems' => fn ($q) => $q->orderBy('id'),
            'purchaseItems.unit', 'purchaseItems.status', 'purchaseItems.deliveryStatus', 'purchaseItems.buyer',
            'purchaseItems.supplier', 'purchaseItems.purchaseOrder', 'purchaseItems.cases.buyer', 'purchaseItems.cases.communications.user',
        ]);
    }

    public function itemCount(): int
    {
        return $this->entrepreneurs->sum(fn (Entrepreneur $e) => $e->purchaseItems->count());
    }

    public function sheets(): array
    {
        $sheets = [$this->matrixSheet()];

        if ($this->type === self::CONTROL) {
            $sheets[] = $this->summarySheet();
        }

        $sheets[] = $this->casesSheet();

        return $sheets;
    }

    private function matrixSheet(): ArraySheet
    {
        $headings = [
            'ITEM', 'NOMBRE DEL EMPRENDIMIENTO', 'NOMBRE DEL EMPRENDEDOR', 'C.C DEL EMPRENDEDOR', 'DATOS DE CONTACTO DEL EMPRENDEDOR',
            'TIPO DE EMPRENDIMIENTO', 'MUNICIPIO', 'GESTOR', 'ESPECIFICACIONES TECNICAS DE LA COMPRA', 'UNI. DE MEDIDA', 'CANT',
            'VALOR UNITARIO', 'PRESUPUESTO DE TRANSPORTE - ENVIO', 'PRESUPUESTO POR ITEM', 'PRESUPUESTO GENERAL AUTORIZADO POR EMPRENDEDOR',
            'COMPRADOR', 'ESTADO', '# SOLPED', '# ORDEN DE COMPRA', 'MIGO', 'VALOR O.C INCLUIDO IVA', 'FECHA ENVIO DE O.C',
            'DIRECCION DE ENTREGA O CENTRO DE ACOPIO', 'UBICACION', 'ESTADO DE ENTREGA', 'FECHA DE ENTREGA NEGOCIADA', 'PROVEEDOR SELECCIONADO',
            'DATOS DE CONTACTO DEL PROVEEDOR', 'CASOS', 'OBSERV GESTOR DEL PROYECTO', 'OBSERV AREA DE ABASTECIMIENTO', 'OBSERV DEL TECNICO DE COMPRAS',
        ];

        $rows = [];

        foreach ($this->entrepreneurs as $e) {
            $p = PurchaseEntrepreneurs::profile($e);

            foreach ($e->purchaseItems as $i) {
                $rows[] = [
                    $i->id, $p['business'], $p['name'], $p['document'], $p['contact'], $p['type'], $p['city'], $p['manager'],
                    $i->specification, $i->unit_label, $i->quantity, (float) $i->unit_price, (float) $i->transport_cost, $i->budget,
                    PurchaseEntrepreneurs::budget($e), $i->buyer?->name, $i->status?->name, $i->solped,
                    $i->purchaseOrder?->number, $i->migo, $i->po_amount !== null ? (float) $i->po_amount : null, $i->po_sent_at?->format('d/m/Y'),
                    $i->delivery_address, $i->location, $i->deliveryStatus?->name, $i->negotiated_delivery_date?->format('d/m/Y'),
                    $i->supplier?->name, $i->supplier?->contact, $i->cases->pluck('number')->implode(', '),
                    $i->manager_notes, $i->supply_notes, $i->purchasing_notes,
                ];
            }
        }

        return new ArraySheet('Matriz de Compras', $headings, $rows, [12, 13, 14, 15, 21]);
    }

    private function summarySheet(): ArraySheet
    {
        $headings = ['ÍTEM', 'NOMBRE DEL EMPRENDIMIENTO', 'NOMBRE DEL EMPRENDEDOR', 'MUNICIPIO', 'TOTAL COMPRA', 'TOTAL PRESUPUESTO APROBADO',
            'PRESUPUESTO PENDIENTE POR EJECUTAR', 'SOBRE EJECUCIÓN PRESUPUESTAL', 'AVANCE EJECUCIÓN', 'CONDICIÓN'];

        $rows = $this->entrepreneurs->values()->map(function (Entrepreneur $e, int $k) {
            $p = PurchaseEntrepreneurs::profile($e);
            $s = PurchaseSummary::forEntrepreneur(PurchaseEntrepreneurs::budget($e), $e->purchaseItems);

            return [$k + 1, $p['business'], $p['name'], $p['city'], $s['total'], $s['authorized'], $s['pending'], $s['over'],
                round($s['advance'] * 100, 1) . '%', $s['condition']];
        })->all();

        return new ArraySheet('Resumen pptal', $headings, $rows, [5, 6, 7, 8]);
    }

    private function casesSheet(): ArraySheet
    {
        $headings = ['N° de Caso', 'Nombre del emprendedor', 'Nombre del emprendimiento', 'Municipio', 'Articulo', 'Petición',
            'Nombre de auxiliar de abastecimiento (comprador)', 'Solución', 'Comunicaciones / Comentarios / Observaciones',
            'Nota del presupuesto', 'Fecha apertura caso', 'Fecha cierre del caso', 'Estado del caso', 'SOLPED', 'ORDEN DE COMPRA (O C)',
            'Migo', 'Estado del pedido'];

        $rows = [];

        foreach ($this->entrepreneurs as $e) {
            $p = PurchaseEntrepreneurs::profile($e);

            foreach ($e->purchaseItems as $i) {
                foreach ($i->cases as $c) {
                    /** @var PurchaseCase $c */
                    $rows[] = [$c->number, $p['name'], $p['business'], $p['city'], "{$i->id} · {$i->specification}", $c->request,
                        $c->buyer?->name, $c->solution, $c->communications->map->asLine()->implode("\n"), $c->budget_note, $c->opened_at?->format('d/m/Y'),
                        $c->closed_at?->format('d/m/Y'), $c->status_label, $i->solped, $i->purchaseOrder?->number, $i->migo, $i->status?->name];
                }
            }
        }

        // La columna 9 (comunicaciones) es el historial, una línea por comunicación.
        return new ArraySheet('Casos', $headings, $rows, [], [9]);
    }
}
