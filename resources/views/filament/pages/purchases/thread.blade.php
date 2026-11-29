@php
    /**
     * Hilo de solo lectura, de la más reciente a la más antigua: observaciones del
     * gestor o comunicaciones de un caso. Cada entrada tiene body, user y created_at.
     *
     * @var \Illuminate\Support\Collection $entries
     * @var string $title  @var string $singular  @var string $plural  @var string $empty
     */
    $initialsOf = fn (?string $name) => collect(explode(' ', (string) $name))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '—';
    $soft = 'rgba(var(--gray-400),0.08)';
@endphp

<div>
    <div style="display:flex;align-items:baseline;justify-content:space-between;gap:.5rem;margin-bottom:.6rem;">
        <span style="font-size:.8rem;font-weight:600;opacity:.8;">{{ $title }}</span>
        <span style="font-size:.75rem;opacity:.6;">{{ $entries->count() }} {{ $entries->count() === 1 ? $singular : $plural }}</span>
    </div>

    @if ($entries->isEmpty())
        <p style="margin:0;padding:.85rem 1rem;border-radius:.6rem;background:{{ $soft }};font-size:.85rem;opacity:.75;">{{ $empty }}</p>
    @else
        <ol style="list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.6rem;max-height:20rem;overflow-y:auto;">
            @foreach ($entries as $entry)
                <li style="display:flex;gap:.65rem;align-items:flex-start;">
                    <span aria-hidden="true" style="flex:none;width:2rem;height:2rem;border-radius:9999px;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;
                        background:{{ $loop->first ? 'rgba(var(--primary-500),0.15)' : $soft }};color:{{ $loop->first ? 'rgb(var(--primary-600))' : 'inherit' }};">
                        {{ $initialsOf($entry->user?->name) }}
                    </span>
                    <div style="flex:1;min-width:0;border-radius:.6rem;padding:.6rem .8rem;
                        {{ $loop->first ? 'background:rgba(var(--primary-500),0.07);border-left:3px solid rgb(var(--primary-500));' : "background:{$soft};" }}">
                        <div style="display:flex;flex-wrap:wrap;align-items:baseline;gap:.1rem .5rem;font-size:.75rem;">
                            <span style="font-weight:600;">{{ $entry->user?->name ?? 'Sistema' }}</span>
                            <span style="opacity:.6;">{{ $entry->created_at?->format('d/m/Y h:i a') }}</span>
                            @if ($loop->first)
                                <span style="opacity:.6;">· la más reciente</span>
                            @endif
                        </div>
                        <div style="margin-top:.25rem;white-space:pre-line;overflow-wrap:anywhere;">{{ $entry->body }}</div>
                    </div>
                </li>
            @endforeach
        </ol>
    @endif
</div>
