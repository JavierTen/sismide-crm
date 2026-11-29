<x-filament-panels::page>
    @include('filament.pages.purchases.budget-notice')

    @if ($this->entrepreneurId)
        {{-- Gestionar ítems: un solo emprendedor; para cambiar se vuelve al listado. --}}
        @include('filament.pages.purchases.entrepreneur-card', ['summary' => $this->entrepreneurSummary()])
    @endif

    {{-- Listado de emprendedores, o los ítems del escogido --}}
    {{ $this->table }}
</x-filament-panels::page>
