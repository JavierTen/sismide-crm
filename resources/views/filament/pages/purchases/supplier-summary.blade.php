@php
    use App\Support\Purchases\Money;

    /** @var array{items: int, entrepreneurs: int, total: float, share: float, year: int} $summary */
    $border = 'rgba(var(--gray-400),0.28)';
    $stats  = [
        ['label' => 'Ítems asignados', 'value' => number_format($summary['items'], 0, ',', '.'), 'hint' => $summary['entrepreneurs'] . ' ' . ($summary['entrepreneurs'] === 1 ? 'emprendedor' : 'emprendedores')],
        ['label' => 'Acumulado de compras', 'value' => Money::format($summary['total']), 'hint' => 'Valor O.C de sus ítems'],
        ['label' => '% Participación', 'value' => Money::percent($summary['share']), 'hint' => 'Del total comprado'],
    ];
@endphp

<div style="display:flex;flex-direction:column;gap:.5rem;">
    <div style="font-size:.75rem;font-weight:600;opacity:.65;text-transform:uppercase;letter-spacing:.04em;">Compras {{ $summary['year'] }}</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.6rem;">
        @foreach ($stats as $stat)
            <div style="border:1px solid {{ $border }};border-radius:.75rem;padding:.7rem .85rem;background:rgba(var(--gray-400),0.06);">
                <div style="font-size:.75rem;opacity:.7;">{{ $stat['label'] }}</div>
                <div style="font-weight:700;font-size:1.05rem;margin-top:.15rem;font-variant-numeric:tabular-nums;">{{ $stat['value'] }}</div>
                <div style="font-size:.72rem;opacity:.6;margin-top:.1rem;">{{ $stat['hint'] }}</div>
            </div>
        @endforeach
    </div>
</div>
