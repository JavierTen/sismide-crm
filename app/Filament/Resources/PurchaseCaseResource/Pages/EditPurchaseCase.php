<?php

namespace App\Filament\Resources\PurchaseCaseResource\Pages;

use App\Filament\Resources\PurchaseCaseResource;
use App\Models\PurchaseCase;
use App\Support\Purchases\PurchaseItems;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditPurchaseCase extends EditRecord
{
    protected static string $resource = PurchaseCaseResource::class;

    public function getTitle(): string
    {
        return "Caso N° {$this->record->number}";
    }

    public function getSubheading(): ?string
    {
        $item = $this->record->item;

        return $item ? "Validación del equipo sobre el ítem {$item->id} de " . ($item->entrepreneur?->business?->business_name ?? '—') . '.' : null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Eliminar caso')
                ->modalHeading(fn () => "¿Eliminar el caso N° {$this->record->number}?")
                ->using(fn (PurchaseCase $record) => PurchaseItems::deleteCase($record))
                ->successNotificationTitle('Caso eliminado'),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return PurchaseItems::saveCase($record, $data);
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Caso guardado';
    }

    protected function getRedirectUrl(): ?string
    {
        return PurchaseCaseResource::getUrl('index');
    }
}
