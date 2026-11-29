<?php

namespace App\Filament\Resources\PurchaseItemResource\Pages;

use App\Filament\Pages\Purchases\PurchaseControl;
use App\Filament\Resources\PurchaseItemResource;
use App\Support\Purchases\Money;
use App\Support\Purchases\PurchaseEntrepreneurs;
use App\Support\Purchases\PurchaseItems;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Seguimiento del ítem: comprador, estado, SOLPED, O.C, entrega y
 * observaciones. Debajo, sus casos y su historial (RF-19).
 */
class EditPurchaseItem extends EditRecord
{
    protected static string $resource = PurchaseItemResource::class;

    public function getTitle(): string
    {
        return "Ítem {$this->record->id} · " . str($this->record->specification)->limit(70);
    }

    public function getSubheading(): ?string
    {
        $profile = PurchaseEntrepreneurs::profile($this->record->entrepreneur->loadMissing(['business', 'city', 'manager', 'characterizations']));

        return "{$profile['business']} · {$profile['name']} · {$profile['city']} · Presupuesto por ítem " . Money::format($this->record->budget);
    }

    public function getBreadcrumbs(): array
    {
        return [$this->controlUrl() => 'Control General', 'Editar ítem'];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Volver al Control General')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url($this->controlUrl()),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['po_number'] = $this->record->purchaseOrder?->number;

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        PurchaseItems::updateTracking($record, $data);

        return $record->refresh();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Ítem actualizado';
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->controlUrl();
    }

    private function controlUrl(): string
    {
        return PurchaseControl::getUrl(['emprendedor' => $this->record->entrepreneur_id]);
    }
}
