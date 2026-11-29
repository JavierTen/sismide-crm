@php
    use App\Filament\Purchases\PurchaseBadges;
    use App\Support\Purchases\Money;

    /** @var array|null $summary  @var \Illuminate\Support\Collection $items */
    $border = 'rgba(var(--gray-400),0.3)';
    $cell   = "padding:.55rem .7rem;border-bottom:1px solid {$border};vertical-align:top;";
    $head   = "padding:.6rem .7rem;border-bottom:1px solid {$border};font-weight:600;opacity:.8;white-space:nowrap;text-align:left;";
@endphp

{{-- Solo consulta: la tarjeta del emprendedor y sus ítems, sin acciones. --}}
<div style="display:flex;flex-direction:column;gap:1rem;">
    @include('filament.pages.purchases.entrepreneur-card', ['summary' => $summary])

    <x-filament::section>
        <x-slot name="heading">Ítems del emprendedor ({{ $items->count() }})</x-slot>

        @if ($items->isEmpty())
            <p style="font-size:.875rem;opacity:.7;">Este emprendedor aún no tiene ítems.</p>
        @else
            <div style="overflow-x:auto;">
                <table style="border-collapse:collapse;width:100%;font-size:.85rem;min-width:max-content;">
                    <thead>
                        <tr>
                            <th style="{{ $head }}">Ítem</th>
                            <th style="{{ $head }}">Especificaciones técnicas de la compra</th>
                            <th style="{{ $head }}">Uni. de medida</th>
                            <th style="{{ $head }}">Cant</th>
                            <th style="{{ $head }}text-align:right;">Valor unitario</th>
                            <th style="{{ $head }}text-align:right;">Transporte</th>
                            <th style="{{ $head }}text-align:right;">Presupuesto por ítem</th>
                            <th style="{{ $head }}">Estado</th>
                            <th style="{{ $head }}">Última observación del gestor</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($items as $item)
                            <tr>
                                <td style="{{ $cell }}">{{ $item->id }}</td>
                                <td style="{{ $cell }}min-width:16rem;white-space:normal;">{{ $item->specification }}</td>
                                <td style="{{ $cell }}">{{ $item->unit_label }}</td>
                                <td style="{{ $cell }}">{{ $item->quantity }}</td>
                                <td style="{{ $cell }}text-align:right;">{{ Money::format($item->unit_price) }}</td>
                                <td style="{{ $cell }}text-align:right;">{{ (float) $item->transport_cost > 0 ? Money::format($item->transport_cost) : '—' }}</td>
                                <td style="{{ $cell }}text-align:right;font-weight:700;">{{ Money::format($item->budget) }}</td>
                                <td style="{{ $cell }}">
                                    <x-filament::badge :color="PurchaseBadges::status($item->status?->code)">{{ $item->status?->name }}</x-filament::badge>
                                </td>
                                <td style="{{ $cell }}min-width:12rem;white-space:normal;">
                                    @if ($item->manager_notes)
                                        {{ $item->manager_notes }}
                                        <span style="display:block;font-size:.75rem;opacity:.7;">{{ $item->managerNotesBy?->name }} · {{ $item->manager_notes_at?->format('d/m/Y') }}</span>
                                    @else
                                        <span style="opacity:.6;">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="6" style="{{ $cell }}text-align:right;font-weight:600;border-bottom:none;">Total presupuesto en ítems</td>
                            <td style="{{ $cell }}text-align:right;font-weight:700;border-bottom:none;">{{ Money::format($summary['in_items'] ?? 0) }}</td>
                            <td colspan="2" style="{{ $cell }}border-bottom:none;"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-filament::section>
</div>
