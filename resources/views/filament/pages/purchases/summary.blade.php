@php
    use App\Support\Purchases\Money;

    /** @var array $s */
    $card   = 'background:rgba(var(--gray-400),0.08);border-radius:.6rem;padding:.85rem 1rem;';
    $label  = 'font-size:.75rem;opacity:.7;';
    $value  = 'font-size:1.25rem;font-weight:700;margin-top:.15rem;';
    $border = 'rgba(var(--gray-400),0.3)';
    $deliveryColors = [
        'pending_delivery' => 'var(--warning-500)',
        'in_warehouse'     => 'var(--info-500)',
        'delivered'        => 'var(--success-500)',
        'not_purchased'    => 'var(--gray-400)',
    ];
@endphp

{{-- Totales del programa --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr));gap:.75rem;">
    <div style="{{ $card }}"><div style="{{ $label }}">Total presupuesto del programa</div><div style="{{ $value }}">{{ Money::format($s['program']) }}</div></div>
    <div style="{{ $card }}">
        <div style="{{ $label }}">Total presupuesto aprobado</div><div style="{{ $value }}">{{ Money::format($s['approved']) }}</div>
        @if ($s['program'] > 0 && $s['approved'] > $s['program'])
            <div style="font-size:.75rem;font-weight:600;color:rgb(var(--danger-600));margin-top:.2rem;">Supera el total del programa en {{ Money::format($s['approved'] - $s['program']) }}</div>
        @endif
    </div>
    <div style="{{ $card }}"><div style="{{ $label }}">Total compra</div><div style="{{ $value }}">{{ Money::format($s['total']) }}</div></div>
    <div style="{{ $card }}"><div style="{{ $label }}">Pendiente por ejecutar</div><div style="{{ $value }}">{{ Money::format($s['pending']) }}</div></div>
    <div style="{{ $card }}">
        <div style="{{ $label }}">Avance ejecución</div><div style="{{ $value }}">{{ Money::percent($s['advance']) }}</div>
        <div style="height:.35rem;background:rgba(var(--gray-400),0.25);border-radius:9999px;overflow:hidden;margin-top:.5rem;">
            <div style="height:100%;width:{{ min($s['advance'] * 100, 100) }}%;background:rgb(var(--primary-600));"></div>
        </div>
    </div>
</div>

<div style="display:flex;flex-wrap:wrap;gap:1rem;align-items:stretch;">
    {{-- Recursos por municipio --}}
    <x-filament::section style="flex:3 1 30rem;min-width:0;">
        <x-slot name="heading">Recursos gestionados por municipio</x-slot>
        <div style="display:flex;flex-direction:column;gap:.7rem;">
            @forelse ($s['by_city'] as $city)
                <div style="display:grid;grid-template-columns:8.5rem minmax(0,1fr) 7.5rem 3.5rem;gap:.75rem;align-items:center;font-size:.875rem;">
                    <strong>{{ $city['city'] }}</strong>
                    <div style="height:.7rem;background:rgba(var(--gray-400),0.25);border-radius:9999px;overflow:hidden;">
                        <div style="height:100%;width:{{ $city['share'] * 100 }}%;background:rgb(var(--primary-600));"></div>
                    </div>
                    <span style="text-align:right;">{{ Money::format($city['amount']) }}</span>
                    <span style="text-align:right;opacity:.7;">{{ Money::percent($city['share']) }}</span>
                </div>
            @empty
                <p style="font-size:.875rem;opacity:.7;">Aún no hay presupuestos autorizados.</p>
            @endforelse
        </div>
    </x-filament::section>

    {{-- Alertas --}}
    <x-filament::section style="flex:2 1 22rem;min-width:0;">
        <x-slot name="heading">Alertas ({{ count($s['alerts']) }})</x-slot>
        <div style="display:flex;flex-direction:column;gap:.5rem;max-height:20rem;overflow-y:auto;">
            @forelse ($s['alerts'] as $alert)
                <button type="button" wire:click="openEntrepreneur({{ $alert['entrepreneur_id'] }})"
                    style="text-align:left;border:1px solid rgb(var(--warning-400));background:rgba(var(--warning-400),0.12);border-radius:.5rem;padding:.6rem .75rem;font-size:.85rem;cursor:pointer;">
                    <strong style="display:block;">{{ $alert['title'] }}</strong>{{ $alert['body'] }}
                </button>
            @empty
                <p style="font-size:.875rem;opacity:.7;">Sin alertas.</p>
            @endforelse
        </div>
    </x-filament::section>
</div>

{{-- Entregas --}}
<x-filament::section>
    <x-slot name="heading">Entregas</x-slot>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(10rem,1fr));gap:.75rem;">
        @foreach ($s['deliveries'] as $d)
            <div style="{{ $card }}border-left:4px solid rgb({{ $deliveryColors[$d['code']] ?? 'var(--gray-400)' }});">
                <div style="{{ $label }}">{{ $d['label'] }}</div><div style="{{ $value }}">{{ $d['count'] }}</div>
            </div>
        @endforeach
    </div>
</x-filament::section>

{{-- Resumen por emprendedor --}}
<x-filament::section>
    <x-slot name="heading">Resumen presupuestal por emprendedor</x-slot>
    <div style="overflow-x:auto;">
        <table style="border-collapse:collapse;width:100%;font-size:.85rem;min-width:max-content;">
            <thead>
                <tr>
                    @foreach (['Ítem', 'Nombre del emprendimiento', 'Nombre del emprendedor', 'Municipio', 'Total compra', 'Presupuesto aprobado', 'Pendiente', 'Sobre ejecución', 'Avance', 'Condición'] as $h)
                        <th style="text-align:{{ in_array($h, ['Total compra', 'Presupuesto aprobado', 'Pendiente', 'Sobre ejecución', 'Avance']) ? 'right' : 'left' }};padding:.6rem .75rem;border-bottom:1px solid {{ $border }};font-weight:600;opacity:.8;white-space:nowrap;">{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($s['rows'] as $k => $r)
                    <tr style="{{ $r['over'] > 0 ? 'background:rgba(var(--warning-400),0.12);' : '' }}">
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};">{{ $k + 1 }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};">
                            <button type="button" wire:click="openEntrepreneur({{ $r['entrepreneur']->id }})" style="color:rgb(var(--primary-600));font-weight:600;background:none;border:none;padding:0;cursor:pointer;text-align:left;">
                                {{ $r['profile']['business'] }}
                            </button>
                        </td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};">{{ $r['profile']['name'] }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};">{{ $r['profile']['city'] }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};text-align:right;">{{ Money::format($r['total']) }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};text-align:right;">{{ $r['authorized'] > 0 ? Money::format($r['authorized']) : 'Sin registrar' }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};text-align:right;">{{ Money::format($r['pending']) }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};text-align:right;">{{ $r['over'] > 0 ? Money::format($r['over']) : '—' }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};text-align:right;">{{ Money::percent($r['advance']) }}</td>
                        <td style="padding:.55rem .75rem;border-bottom:1px solid {{ $border }};">
                            <x-filament::badge :color="$r['closed'] ? 'success' : 'warning'">{{ $r['condition'] }}</x-filament::badge>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="padding:1rem;opacity:.7;">No hay emprendedores habilitados para compras en este año.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
