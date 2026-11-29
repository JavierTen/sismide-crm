@php
    use App\Support\Purchases\Money;

    /** @var array{individual: int, associative: int, untyped: int, committed: float, total: float, over: float} $c  @var \App\Models\PurchaseProgram $program */
    $border = 'rgba(var(--gray-400),0.28)';
    $tile   = "border:1px solid {$border};border-radius:.75rem;padding:.7rem .85rem;background:rgba(var(--gray-400),0.06);";
    $plural = fn (int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
@endphp

<div style="display:flex;flex-direction:column;gap:.5rem;">
    <div style="font-size:.75rem;font-weight:600;opacity:.65;text-transform:uppercase;letter-spacing:.04em;">Habilitados para compras en {{ $program->year }}</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(9.5rem,1fr));gap:.6rem;">
        <div style="{{ $tile }}">
            <div style="font-size:.75rem;opacity:.7;">Individuales</div>
            <div style="font-weight:700;font-size:1.05rem;margin-top:.15rem;font-variant-numeric:tabular-nums;">{{ Money::format($c['individual'] * $program->budgetFor('individual')) }}</div>
            <div style="font-size:.72rem;opacity:.6;margin-top:.1rem;">{{ $plural($c['individual'], 'emprendimiento', 'emprendimientos') }} × {{ Money::format($program->budgetFor('individual')) }}</div>
        </div>
        <div style="{{ $tile }}">
            <div style="font-size:.75rem;opacity:.7;">Asociativos</div>
            <div style="font-weight:700;font-size:1.05rem;margin-top:.15rem;font-variant-numeric:tabular-nums;">{{ Money::format($c['associative'] * $program->budgetFor('associative')) }}</div>
            <div style="font-size:.72rem;opacity:.6;margin-top:.1rem;">{{ $plural($c['associative'], 'emprendimiento', 'emprendimientos') }} × {{ Money::format($program->budgetFor('associative')) }}</div>
        </div>
        <div style="{{ $tile }}{{ $c['over'] > 0 ? 'border-color:rgb(var(--danger-400));background:rgba(var(--danger-400),0.08);' : '' }}">
            <div style="font-size:.75rem;opacity:.7;">Comprometido</div>
            <div style="font-weight:700;font-size:1.05rem;margin-top:.15rem;font-variant-numeric:tabular-nums;">{{ Money::format($c['committed']) }}</div>
            <div style="font-size:.72rem;opacity:.6;margin-top:.1rem;">de {{ Money::format($c['total']) }} del programa</div>
        </div>
    </div>

    @if ($c['over'] > 0)
        <div style="font-size:.8rem;font-weight:600;color:rgb(var(--danger-600));">Lo comprometido supera el total del programa en {{ Money::format($c['over']) }}.</div>
    @endif
    @if ($c['untyped'] > 0)
        <div style="font-size:.8rem;color:rgb(var(--warning-700));">{{ $plural($c['untyped'], 'habilitado no tiene', 'habilitados no tienen') }} tipo de emprendimiento en la caracterización: quedan sin presupuesto.</div>
    @endif
</div>
