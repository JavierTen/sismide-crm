<?php

namespace App\Filament\Resources\PurchaseCaseResource\Pages;

use App\Filament\Resources\PurchaseCaseResource;
use App\Models\PurchaseCase;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPurchaseCases extends ListRecords
{
    protected static string $resource = PurchaseCaseResource::class;

    /** Contadores de abiertos y cerrados, y filtro por estado (RF-24). */
    public function getTabs(): array
    {
        $base = fn () => PurchaseCaseResource::getEloquentQuery();

        return [
            'all'    => Tab::make('Todos')->badge(fn () => $base()->count()),
            'open'   => Tab::make('Abiertos')
                ->badge(fn () => $base()->where('status', PurchaseCase::OPEN)->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PurchaseCase::OPEN)),
            'closed' => Tab::make('Cerrados')
                ->badge(fn () => $base()->where('status', PurchaseCase::CLOSED)->count())
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', PurchaseCase::CLOSED)),
        ];
    }
}
