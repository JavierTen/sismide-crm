<x-filament-panels::page>
    @include('filament.pages.purchases.budget-notice')

    <x-filament::tabs>
        <x-filament::tabs.item :active="$this->tab === 'control'" wire:click="$set('tab', 'control')" icon="heroicon-o-table-cells">
            Control por emprendedor
        </x-filament::tabs.item>
        <x-filament::tabs.item :active="$this->tab === 'summary'" wire:click="$set('tab', 'summary')" icon="heroicon-o-chart-bar">
            Resumen general
        </x-filament::tabs.item>
    </x-filament::tabs>

    @if ($this->tab === 'summary')
        @include('filament.pages.purchases.summary', ['s' => $this->programSummary()])
    @else
        {{-- Listado de emprendedores, o la tarjeta y el control del escogido (para cambiar se vuelve al listado). --}}
        @if ($this->entrepreneurId)
            @include('filament.pages.purchases.entrepreneur-card', ['summary' => $this->entrepreneurSummary()])
        @endif

        {{ $this->table }}
    @endif
</x-filament-panels::page>
