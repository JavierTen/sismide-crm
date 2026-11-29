<?php

namespace App\Filament\Pages\Purchases;

use App\Exports\PurchasesExport;
use App\Filament\Pages\Purchases\Concerns\SelectsPurchaseEntrepreneur;
use App\Filament\Purchases\PurchaseBadges;
use App\Filament\Purchases\PurchaseForms;
use App\Filament\Resources\PurchaseItemResource;
use App\Models\PurchaseItem;
use App\Support\ExportLogger;
use App\Support\Purchases\Money;
use App\Support\Purchases\PurchaseEntrepreneurs;
use App\Support\Purchases\PurchaseItems;
use App\Support\Purchases\PurchaseSummary;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Attributes\Url;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 2. Control General: seguimiento de cada ítem (comprador, estado, SOLPED, O.C,
 * entrega y casos) y resumen general del programa, calculado desde los ítems.
 */
class PurchaseControl extends Page implements HasTable
{
    use InteractsWithTable;
    use SelectsPurchaseEntrepreneur;

    protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Módulo de Compras';
    protected static ?string $navigationLabel = 'Control General';
    protected static ?string $title           = 'Control General';
    protected static ?string $slug            = 'compras/control';
    protected static ?int    $navigationSort  = 2;

    protected static string $view = 'filament.pages.purchases.control';

    #[Url(as: 'vista')]
    public string $tab = 'control';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('listPurchaseControl') ?? false;
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getUrl() => static::$title,
            $this->tab === 'summary' ? 'Resumen general' : ($this->selectedEntrepreneur()?->business?->business_name ?? 'Listado'),
        ];
    }

    /** Desde el Resumen general: abrir el control de un emprendimiento. */
    public function openEntrepreneur(int $entrepreneurId): void
    {
        if (array_key_exists($entrepreneurId, $this->entrepreneurOptions())) {
            $this->entrepreneurId = $entrepreneurId;
            $this->tab = 'control';
            $this->resetTable();
        }
    }

    public function programSummary(): array
    {
        return PurchaseSummary::program(PurchaseEntrepreneurs::all()->load(['purchaseItems.status', 'purchaseItems.deliveryStatus']));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Exportar Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn () => $this->export())
                ->visible(fn () => $this->tab === 'summary'),
        ];
    }

    public function export()
    {
        $fileName = 'Control_General_' . now()->format('Y-m-d-His') . '.xlsx';
        $export   = new PurchasesExport(PurchasesExport::CONTROL);

        ExportLogger::log('Control General (Módulo de Compras)', ['file' => $fileName, 'records' => $export->itemCount()]);

        return Excel::download($export, $fileName);
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();
        // Los datos del emprendedor son los mismos en todas las filas: se leen una vez.
        $profile = null;
        $p = function (string $key) use (&$profile) {
            $profile ??= ($x = $this->selectedEntrepreneur()) ? PurchaseEntrepreneurs::profile($x) : [];

            return $profile[$key] ?? '—';
        };
        $money = fn ($state) => $state !== null && $state !== '' ? Money::format($state) : '—';

        // Columnas en el orden de la hoja "2 Control - Tabla" del anexo.
        return $table
            ->query(fn () => PurchaseItem::query()
                ->where('entrepreneur_id', $this->entrepreneurId ?? 0)
                ->with(['unit', 'status', 'deliveryStatus', 'buyer', 'supplier', 'purchaseOrder', 'cases', 'entrepreneur.characterizations']))
            ->heading('Control de ítems y casos')
            ->defaultSort('id')
            ->paginated(false)
            ->emptyStateHeading('Este emprendedor aún no tiene ítems en la Matriz de adquisición')
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label('Exportar Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(fn () => $this->export()),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('id')->label('Ítem'),
                Tables\Columns\TextColumn::make('business')->label('Nombre del emprendimiento')->state(fn () => $p('business')),
                Tables\Columns\TextColumn::make('person')->label('Nombre del emprendedor')->state(fn () => $p('name')),
                Tables\Columns\TextColumn::make('document')->label('C.C del emprendedor')->state(fn () => $p('document')),
                Tables\Columns\TextColumn::make('contact')->label('Datos de contacto del emprendedor')->state(fn () => $p('contact')),
                Tables\Columns\TextColumn::make('type')->label('Tipo de emprendimiento')->state(fn () => $p('type')),
                Tables\Columns\TextColumn::make('city')->label('Municipio')->state(fn () => $p('city')),
                Tables\Columns\TextColumn::make('specification')->label('Especificaciones técnicas de la compra')->wrap()->limit(120),
                Tables\Columns\TextColumn::make('unit_label')->label('Uni. de medida')->state(fn (PurchaseItem $record) => $record->unit_label),
                Tables\Columns\TextColumn::make('quantity')->label('Cant')->alignEnd(),
                Tables\Columns\TextColumn::make('unit_price')->label('Valor unitario')->formatStateUsing($money)->alignEnd(),
                Tables\Columns\TextColumn::make('transport_cost')->label('Presupuesto de transporte - envío')->formatStateUsing(fn ($state) => (float) $state > 0 ? Money::format($state) : '—')->alignEnd(),
                Tables\Columns\TextColumn::make('budget')->label('Presupuesto por ítem')->state(fn (PurchaseItem $record) => $record->budget)->formatStateUsing($money)->weight('bold')->alignEnd(),
                Tables\Columns\TextColumn::make('authorized')->label('Presupuesto general autorizado por emprendedor')
                    ->state(fn (PurchaseItem $record) => $record->entrepreneur ? PurchaseEntrepreneurs::budget($record->entrepreneur) : null)->formatStateUsing($money)->alignEnd(),
                Tables\Columns\TextColumn::make('buyer.name')->label('Comprador / auxiliar de abastecimiento')->placeholder('Sin asignar'),
                Tables\Columns\TextColumn::make('status.name')->label('Estado')->badge()->color(fn (PurchaseItem $record) => PurchaseBadges::status($record->status?->code)),
                Tables\Columns\TextColumn::make('solped')->label('# SOLPED')->placeholder('—'),
                Tables\Columns\TextColumn::make('purchaseOrder.number')->label('# Orden de compra')->placeholder('—'),
                Tables\Columns\TextColumn::make('po_amount')->label('Valor O.C incluido IVA')->formatStateUsing($money)->placeholder('—')->alignEnd(),
                Tables\Columns\TextColumn::make('po_sent_at')->label('Fecha envío de O.C')->date('d/m/Y')->placeholder('—'),
                Tables\Columns\TextColumn::make('delivery_address')->label('Dirección de entrega o centro de acopio')->placeholder('—'),
                Tables\Columns\TextColumn::make('deliveryStatus.name')->label('Estado de entrega')->badge()
                    ->color(fn (PurchaseItem $record) => PurchaseBadges::delivery($record->deliveryStatus?->code))->placeholder('—'),
                Tables\Columns\TextColumn::make('negotiated_delivery_date')->label('Fecha de entrega negociada')->date('d/m/Y')->placeholder('—')
                    ->color(fn (PurchaseItem $record) => $record->isDeliveryOverdue() ? 'danger' : null)
                    ->tooltip(fn (PurchaseItem $record) => $record->isDeliveryOverdue() ? 'Entrega vencida' : null),
                Tables\Columns\TextColumn::make('supplier.name')->label('Proveedor seleccionado')->placeholder('—'),
                Tables\Columns\TextColumn::make('supplier.contact')->label('Datos de contacto del proveedor')->placeholder('—'),
                Tables\Columns\TextColumn::make('cases_list')->label('Casos')
                    ->state(fn (PurchaseItem $record) => $record->cases->pluck('number')->map(fn ($n) => "N° {$n}")->implode(', ') ?: null)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('manager_notes')->label('Observ. gestor del proyecto')->wrap()->limit(80)->placeholder('—'),
                Tables\Columns\TextColumn::make('supply_notes')->label('Observ. área de abastecimiento')->wrap()->limit(80)->placeholder('—'),
                Tables\Columns\TextColumn::make('purchasing_notes')->label('Observ. del técnico de compras')->wrap()->limit(80)->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('track')
                    ->label('')
                    ->tooltip('Editar seguimiento')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (PurchaseItem $record) => PurchaseItemResource::getUrl('edit', ['record' => $record]))
                    ->visible(fn () => $user->can('editPurchaseControl')),

                Tables\Actions\Action::make('add_case')
                    ->label('')
                    ->tooltip('Agregar caso')
                    ->icon('heroicon-o-plus-circle')
                    ->color('success')
                    ->modalHeading('Agregar caso')
                    ->modalDescription(fn (PurchaseItem $record) => "Validación del equipo sobre el ítem {$record->id}.")
                    ->modalWidth('5xl')
                    ->fillForm(fn (PurchaseItem $record) => ['purchase_item_id' => $record->id, 'buyer_id' => $record->buyer_id, 'opened_at' => today(), 'status' => 'open'])
                    ->form(fn (PurchaseItem $record) => PurchaseForms::purchaseCase(null, $record))
                    ->modalSubmitActionLabel('Guardar caso')
                    ->action(fn (array $data) => PurchaseItems::saveCase(null, $data))
                    ->successNotificationTitle('Caso guardado')
                    ->visible(fn () => $user->can('createPurchaseCase')),
            ]);
    }
}
