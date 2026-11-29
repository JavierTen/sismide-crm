@php
    use App\Support\Purchases\Money;

    /** @var array|null $summary */
    $kpi = 'background:rgba(var(--gray-400),0.08);border-radius:.6rem;padding:.75rem .9rem;';
@endphp

@if ($summary)
    <x-filament::section>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:.75rem;align-items:flex-start;">
            <div style="min-width:0;">
                <div style="font-size:1.1rem;font-weight:700;">{{ $summary['profile']['business'] }}</div>
                <div style="font-size:.85rem;opacity:.75;margin-top:.2rem;">
                    {{ $summary['profile']['name'] }} · {{ $summary['profile']['city'] }} · C.C {{ $summary['profile']['document'] }}
                    · {{ $summary['profile']['type'] }} · Gestor: {{ $summary['profile']['manager'] }}
                </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:.4rem;">
                @if ($summary['over'] > 0)
                    <x-filament::badge color="warning">Sobre ejecución: {{ Money::format($summary['over']) }}</x-filament::badge>
                @endif
                @if ($summary['excess'] > 0)
                    <x-filament::badge color="warning">Ítems superan el presupuesto en {{ Money::format($summary['excess']) }}</x-filament::badge>
                @endif
                <x-filament::badge :color="$summary['closed'] ? 'success' : 'warning'">{{ $summary['condition'] }}</x-filament::badge>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(10rem,1fr));gap:.75rem;margin-top:1rem;">
            <div style="{{ $kpi }}">
                <div style="font-size:.75rem;opacity:.7;">Presupuesto autorizado</div>
                <div style="font-size:1.15rem;font-weight:700;">{{ $summary['authorized'] > 0 ? Money::format($summary['authorized']) : 'Sin configurar' }}</div>
                <div style="font-size:.72rem;opacity:.6;margin-top:.1rem;">
                    {{ $summary['authorized'] > 0 ? 'Por ser ' . mb_strtolower($summary['profile']['type']) : $summary['profile']['type'] }}
                </div>
            </div>
            <div style="{{ $kpi }}"><div style="font-size:.75rem;opacity:.7;">Presupuesto en ítems</div><div style="font-size:1.15rem;font-weight:700;">{{ Money::format($summary['in_items']) }}</div></div>
            <div style="{{ $kpi }}"><div style="font-size:.75rem;opacity:.7;">Total compra (O.C)</div><div style="font-size:1.15rem;font-weight:700;">{{ Money::format($summary['total']) }}</div></div>
            <div style="{{ $kpi }}"><div style="font-size:.75rem;opacity:.7;">Pendiente por ejecutar</div><div style="font-size:1.15rem;font-weight:700;">{{ Money::format($summary['pending']) }}</div></div>
            <div style="{{ $kpi }}"><div style="font-size:.75rem;opacity:.7;">Avance ejecución</div><div style="font-size:1.15rem;font-weight:700;">{{ Money::percent($summary['advance']) }}</div></div>
        </div>

        <div style="height:.5rem;background:rgba(var(--gray-400),0.25);border-radius:9999px;overflow:hidden;margin-top:.9rem;" role="progressbar" aria-valuenow="{{ round($summary['advance'] * 100) }}" aria-valuemin="0" aria-valuemax="100">
            <div style="height:100%;width:{{ min($summary['advance'] * 100, 100) }}%;background:rgb(var(--primary-600));"></div>
        </div>
    </x-filament::section>
@else
    <x-filament::section>
        <p style="font-size:.9rem;opacity:.75;">
            No hay emprendedores habilitados para compras en este año. Se habilitan en el Consolidado de Evaluaciones con el botón "Habilitar para compras".
        </p>
    </x-filament::section>
@endif
