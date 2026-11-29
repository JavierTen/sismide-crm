@php
    use App\Filament\Purchases\PurchaseBadges;
    use App\Support\Purchases\Money;

    /** @var \App\Models\PurchaseItem $item  @var \Illuminate\Support\Collection<int, \App\Models\PurchaseItemObservation> $observations */
    $initialsOf = fn (?string $name) => collect(explode(' ', (string) $name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '—';
    $manager  = $item->entrepreneur?->manager;
    $soft     = 'rgba(var(--gray-400),0.08)';
    $border   = 'rgba(var(--gray-400),0.28)';
@endphp

<div style="display:flex;flex-direction:column;gap:1rem;">
    {{-- El ítem --}}
    <div style="border:1px solid {{ $border }};border-radius:.75rem;padding:.9rem 1rem;background:{{ $soft }};display:flex;flex-direction:column;gap:.55rem;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.75rem;">
            <div style="min-width:0;">
                <div style="font-size:.75rem;font-weight:600;opacity:.65;text-transform:uppercase;letter-spacing:.04em;">Ítem {{ $item->id }}</div>
                <div style="font-weight:600;margin-top:.15rem;overflow-wrap:anywhere;">{{ $item->specification }}</div>
            </div>
            <x-filament::badge :color="PurchaseBadges::status($item->status?->code)">{{ $item->status?->name }}</x-filament::badge>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:.35rem 1.25rem;font-size:.825rem;opacity:.8;">
            <span>{{ $item->quantity }} × {{ $item->unit_label }}</span>
            <span>Valor unitario {{ Money::format($item->unit_price) }}</span>
            <span style="font-weight:700;opacity:1;">Presupuesto {{ Money::format($item->budget) }}</span>
        </div>
    </div>

    {{-- El gestor --}}
    <div style="display:flex;align-items:center;gap:.75rem;">
        <div aria-hidden="true" style="width:2.5rem;height:2.5rem;border-radius:9999px;background:rgba(var(--primary-500),0.15);color:rgb(var(--primary-600));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;flex:none;">
            {{ $initialsOf($manager?->name) }}
        </div>
        <div>
            <div style="font-weight:600;">{{ $manager?->name ?? 'Sin gestor asignado' }}</div>
            <div style="font-size:.8rem;opacity:.7;">Gestor del emprendedor · {{ $item->entrepreneur?->city?->name ?? '—' }}</div>
        </div>
    </div>

    {{-- Hilo de observaciones, de la más reciente a la más antigua --}}
    @include('filament.pages.purchases.thread', [
        'entries'  => $observations,
        'title'    => 'Observaciones',
        'singular' => 'observación',
        'plural'   => 'observaciones',
        'empty'    => 'Aún no hay observaciones sobre este ítem.',
    ])
</div>
