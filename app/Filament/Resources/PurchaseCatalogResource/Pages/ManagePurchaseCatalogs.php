<?php

namespace App\Filament\Resources\PurchaseCatalogResource\Pages;

use App\Filament\Resources\PurchaseCatalogResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePurchaseCatalogs extends ManageRecords
{
    protected static string $resource = PurchaseCatalogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->createAnother(false),
        ];
    }
}
