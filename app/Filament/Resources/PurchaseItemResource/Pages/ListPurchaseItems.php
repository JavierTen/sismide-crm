<?php

namespace App\Filament\Resources\PurchaseItemResource\Pages;

use App\Filament\Pages\Purchases\PurchaseControl;
use App\Filament\Resources\PurchaseItemResource;
use Filament\Resources\Pages\ListRecords;

/** Los ítems se consultan en el Control General. */
class ListPurchaseItems extends ListRecords
{
    protected static string $resource = PurchaseItemResource::class;

    public function mount(): void
    {
        $this->redirect(PurchaseControl::getUrl());
    }
}
