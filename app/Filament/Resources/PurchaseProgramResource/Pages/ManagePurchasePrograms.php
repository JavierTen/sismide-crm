<?php

namespace App\Filament\Resources\PurchaseProgramResource\Pages;

use App\Filament\Resources\PurchaseProgramResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManagePurchasePrograms extends ManageRecords
{
    protected static string $resource = PurchaseProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->modalHeading('Nuevo presupuesto de compras')
                ->modalDescription('El total del programa del año y cuánto tiene cada emprendimiento según su tipo.')
                ->modalIcon('heroicon-o-banknotes')
                ->modalIconColor('primary')
                ->stickyModalHeader()
                ->stickyModalFooter()
                ->modalWidth('2xl')
                ->modalSubmitAction(fn ($action) => $action->label('Guardar presupuesto')->icon('heroicon-o-check'))
                ->createAnother(false)
                ->successNotificationTitle('Presupuesto guardado'),
        ];
    }
}
