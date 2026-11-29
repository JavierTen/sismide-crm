@php
    use App\Filament\Purchases\PurchaseBadges;
    use App\Support\Purchases\Money;

    /** @var \App\Models\PurchaseItem $item  @var \Illuminate\Support\Collection $previous */
    $manager  = $item->entrepreneur?->manager;
    $initials = collect(explode(' ', (string) $manager?->name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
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
            {{ $initials ?: '—' }}
        </div>
        <div>
            <div style="font-weight:600;">{{ $manager?->name ?? 'Sin gestor asignado' }}</div>
            <div style="font-size:.8rem;opacity:.7;">Gestor del emprendedor · {{ $item->entrepreneur?->city?->name ?? '—' }}</div>
        </div>
    </div>

    {{-- Observación actual --}}
    @if ($item->manager_notes)
        <div style="border-left:3px solid rgb(var(--primary-500));background:rgba(var(--primary-500),0.07);border-radius:.5rem;padding:.75rem .9rem;">
            <div style="font-size:.75rem;font-weight:600;opacity:.7;margin-bottom:.3rem;">Observación actual</div>
            <div style="white-space:pre-line;">{{ $item->manager_notes }}</div>
            <div style="font-size:.75rem;opacity:.65;margin-top:.45rem;">
                {{ $item->managerNotesBy?->name ?? '—' }} · {{ $item->manager_notes_at?->format('d/m/Y h:i a') }}
            </div>
        </div>
    @endif

    {{-- Observaciones anteriores (del historial del ítem) --}}
    @if ($previous->isNotEmpty())
        <details style="font-size:.85rem;">
            <summary style="cursor:pointer;font-weight:600;opacity:.8;">Observaciones anteriores ({{ $previous->count() }})</summary>
            <ul style="list-style:none;margin:.6rem 0 0;padding:0;display:flex;flex-direction:column;gap:.5rem;">
                @foreach ($previous as $p)
                    <li style="border:1px solid {{ $border }};border-radius:.5rem;padding:.55rem .75rem;">
                        <div style="white-space:pre-line;">{{ $p['text'] }}</div>
                        <div style="font-size:.75rem;opacity:.65;margin-top:.25rem;">{{ $p['user'] }} · {{ $p['date'] }}</div>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</div>
