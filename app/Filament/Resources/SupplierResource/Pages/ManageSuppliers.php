<?php

namespace App\Filament\Resources\SupplierResource\Pages;

use App\Filament\Resources\SupplierResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageSuppliers extends ManageRecords
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->modalHeading('Nuevo proveedor')
                ->modalDescription('Queda disponible para asignarlo a los ítems en el Control General.')
                ->modalIcon('heroicon-o-building-storefront')
                ->modalIconColor('primary')
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->modalWidth('2xl')
                ->modalSubmitAction(fn ($action) => $action->label('Guardar proveedor')->icon('heroicon-o-check'))
                ->createAnother(false)
                ->successNotificationTitle('Proveedor guardado'),
        ];
    }
}
