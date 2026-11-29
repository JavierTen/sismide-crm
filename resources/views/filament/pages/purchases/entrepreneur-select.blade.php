{{-- Selector del emprendimiento: muestra municipio y gestor (RF-05). --}}
<x-filament::section>
    <div style="display:flex;flex-direction:column;gap:.4rem;max-width:44rem;">
        <label for="purchase-entrepreneur" style="font-size:.875rem;font-weight:600;">Emprendimiento</label>
        <x-filament::input.wrapper>
            <x-filament::input.select id="purchase-entrepreneur" wire:model.live="entrepreneurId">
                @forelse ($options as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @empty
                    <option value="">Sin emprendedores habilitados</option>
                @endforelse
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <span style="font-size:.8rem;opacity:.7;">{{ count($options) }} {{ count($options) === 1 ? 'emprendedor habilitado' : 'emprendedores habilitados' }} para compras en el año.</span>
    </div>
</x-filament::section>
