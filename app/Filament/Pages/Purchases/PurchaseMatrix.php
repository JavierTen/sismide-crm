<?php

namespace App\Filament\Pages\Purchases;

use App\Exports\PurchasesExport;
use App\Filament\Pages\Purchases\Concerns\SelectsPurchaseEntrepreneur;
use App\Filament\Purchases\PurchaseForms;
use App\Models\Entrepreneur;
use App\Models\PurchaseItem;
use App\Support\ExportLogger;
use App\Support\Purchases\Money;
use App\Support\Purchases\PurchaseEntrepreneurs;
use App\Support\Purchases\PurchaseItems;
use App\Support\Purchases\PurchaseSummary;
use Filament\Actions;
use Filament\Pages\Page;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Maatwebsite\Excel\Facades\Excel;

/**
 * 1. Matriz de adquisición: ítems de cada emprendedor y su presupuesto
 * autorizado, con la observación del gestor por ítem. Aquí no se abren casos.
 *
 * Abre con el listado de emprendedores habilitados; al escoger uno se ven su
 * tarjeta y sus ítems (?emprendedor=).
 */
class PurchaseMatrix extends Page implements HasTable
{
    use InteractsWithTable;
    use SelectsPurchaseEntrepreneur;

    protected static ?string $navigationIcon  = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Módulo de Compras';
    protected static ?string $navigationLabel = 'Matriz de adquisición';
    protected static ?string $title           = 'Matriz de adquisición';
    protected static ?string $slug            = 'compras/matriz';
    protected static ?int    $navigationSort  = 1;

    protected static string $view = 'filament.pages.purchases.matrix';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('listPurchaseMatrix') ?? false;
    }

    /** Sin emprendimiento en la URL se muestra el listado de emprendedores. */
    protected function selectsFirstEntrepreneurByDefault(): bool
    {
        return false;
    }

    public static function entrepreneurUrl(int $entrepreneurId): string
    {
        return static::getUrl(['emprendedor' => $entrepreneurId]);
    }

    public function getBreadcrumbs(): array
    {
        return [
            static::getUrl() => static::$title,
            $this->entrepreneurId ? ($this->selectedEntrepreneur()?->business?->business_name ?? 'Ítems') : 'Listado',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label('Volver al listado')
                ->icon('heroicon-o-arrow-left')
                ->color('gray')
                ->url(static::getUrl())
                ->visible(fn () => (bool) $this->entrepreneurId),

            // Como en los demás listados: crear en la cabecera de la página.
            Actions\CreateAction::make('add')
                ->model(PurchaseItem::class)
                ->modelLabel('ítem')
                ->modalHeading(fn () => 'Agregar ítem · ' . ($this->selectedEntrepreneur()?->business?->business_name ?? ''))
                ->modalWidth('5xl')
                ->form(fn () => PurchaseForms::item(null, $this->entrepreneurId))
                ->fillForm(fn () => ['unit_id' => PurchaseForms::defaultUnitId(), 'quantity' => 1, 'transport_cost' => 0])
                ->modalSubmitActionLabel('Guardar ítem')
                ->createAnother(false)
                // "Guardar y agregar otro": el formulario queda limpio para el siguiente ítem.
                ->extraModalFooterActions(fn (Actions\CreateAction $action) => [
                    $action->makeModalSubmitAction('createAnother', ['another' => true])->label('Guardar y agregar otro'),
                ])
                // El ítem siempre es del emprendedor de la pantalla.
                ->using(fn (array $data) => PurchaseItems::create(['entrepreneur_id' => $this->entrepreneurId] + $data))
                ->successNotificationTitle(fn (PurchaseItem $record) => PurchaseSummary::forModel($record->entrepreneur)['excess'] > 0
                    ? 'Ítem guardado con alerta: los ítems superan el presupuesto autorizado'
                    : 'Ítem guardado')
                ->visible(fn () => $this->entrepreneurId && auth()->user()->can('createPurchaseItem')),
        ];
    }

    public function table(Table $table): Table
    {
        return $this->entrepreneurId ? $this->itemsTable($table) : $this->entrepreneursTable($table);
    }

    /** "Exportar Excel", con el mismo estilo de los demás listados. */
    private function exportAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('export')
            ->label('Exportar Excel')
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->action(function () {
                $fileName = 'Matriz_de_adquisicion_' . now()->format('Y-m-d-His') . '.xlsx';
                $export   = new PurchasesExport(PurchasesExport::MATRIX);

                ExportLogger::log('Matriz de adquisición (Módulo de Compras)', ['file' => $fileName, 'records' => $export->itemCount()]);

                return Excel::download($export, $fileName);
            });
    }

    /**
     * Listado: una fila por emprendedor habilitado, con su presupuesto y
     * avance. Al abrir uno se ven su tarjeta y sus ítems.
     */
    private function entrepreneursTable(Table $table): Table
    {
        $summary = fn (Entrepreneur $record) => PurchaseSummary::forEntrepreneur(PurchaseEntrepreneurs::budget($record), $record->purchaseItems);
        $money   = fn ($state) => Money::format($state);

        return $table
            ->query(fn () => PurchaseEntrepreneurs::query()->with(['purchaseItems.status'])->withCount('purchaseItems'))
            ->defaultSort('full_name')
            ->recordAction('view') // clic en la fila: ver (solo consulta)
            ->emptyStateHeading('No hay emprendedores habilitados para compras')
            ->emptyStateDescription('Se habilitan en el Consolidado de Evaluaciones con el botón del carrito.')
            ->headerActions([$this->exportAction()])
            ->columns([
                Tables\Columns\TextColumn::make('full_name')->label('Emprendedor')->searchable()->sortable()->wrap(),
                Tables\Columns\TextColumn::make('business.business_name')->label('Emprendimiento')->searchable()->sortable()->wrap(),
                Tables\Columns\TextColumn::make('city.name')->label('Municipio')->sortable(),
                Tables\Columns\TextColumn::make('manager.name')->label('Gestor')->placeholder('Sin gestor'),
                Tables\Columns\TextColumn::make('authorized')->label('Presupuesto autorizado')
                    ->state(fn (Entrepreneur $record) => PurchaseEntrepreneurs::budget($record) ?: null)
                    ->formatStateUsing($money)->placeholder('Sin configurar')
                    ->description(fn (Entrepreneur $record) => PurchaseEntrepreneurs::profile($record)['type']),
                Tables\Columns\TextColumn::make('purchase_items_count')->label('Ítems')->alignCenter(),
                Tables\Columns\TextColumn::make('in_items')->label('Presupuesto en ítems')
                    ->state(fn (Entrepreneur $record) => $summary($record)['in_items'])
                    ->formatStateUsing($money)
                    ->color(fn (Entrepreneur $record) => $summary($record)['excess'] > 0 ? 'warning' : null)
                    ->tooltip(fn (Entrepreneur $record) => $summary($record)['excess'] > 0 ? 'Los ítems superan el presupuesto autorizado' : null),
                Tables\Columns\TextColumn::make('total')->label('Total compra (O.C)')
                    ->state(fn (Entrepreneur $record) => $summary($record)['total'])->formatStateUsing($money),
                Tables\Columns\TextColumn::make('advance')->label('Avance')
                    ->state(fn (Entrepreneur $record) => $summary($record)['advance'])
                    ->formatStateUsing(fn ($state) => Money::percent((float) $state)),
                Tables\Columns\TextColumn::make('condition')->label('Condición')->badge()
                    ->state(fn (Entrepreneur $record) => $summary($record)['condition'])
                    ->color(fn ($state) => $state === 'Cerrado' ? 'success' : 'warning'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('city_id')->label('Municipio')->relationship('city', 'name')->preload(),
                Tables\Filters\SelectFilter::make('manager_id')->label('Gestor')->relationship('manager', 'name')->preload(),
            ])
            ->actions([
                // Ver: solo consulta, en una ventana. Nada se puede modificar desde aquí.
                Tables\Actions\Action::make('view')
                    ->label('')
                    ->icon('heroicon-o-eye')
                    ->tooltip('Ver ítems')
                    ->modalHeading(fn (Entrepreneur $record) => 'Ítems de ' . ($record->business?->business_name ?? $record->full_name))
                    ->modalWidth('7xl')
                    ->modalContent(fn (Entrepreneur $record) => view('filament.pages.purchases.items-view', [
                        'summary' => PurchaseForms::summaryFor($record),
                        'items'   => $record->purchaseItems()->with(['unit', 'status', 'managerNotesBy'])->orderBy('id')->get(),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Cerrar'),

                // Gestionar: la pantalla donde se agregan, editan y eliminan los ítems.
                Tables\Actions\Action::make('manage')
                    ->label('')
                    ->icon('heroicon-o-pencil-square')
                    ->tooltip('Gestionar ítems')
                    ->url(fn (Entrepreneur $record) => static::entrepreneurUrl($record->id))
                    ->visible(fn () => auth()->user()->canAny(['createPurchaseItem', 'editPurchaseItem', 'deletePurchaseItem', 'writePurchaseObservation', 'writeAnyPurchaseObservation'])),
            ]);
    }

    /** El ícono abre el hilo si hay observaciones o si el usuario puede escribir una. */
    private function opensObservations(PurchaseItem $record): bool
    {
        return $record->observations_count > 0 || PurchaseItems::canWriteObservation($record);
    }

    /**
     * Hilo de observaciones del gestor. Cada vez se agrega una observación nueva; solo escribe
     * el gestor del emprendedor (o quien pueda en cualquiera) y los demás ven el hilo.
     */
    private function observationAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('observation')
            ->modalHeading('Observaciones del gestor')
            ->modalDescription(fn (PurchaseItem $record) => $record->entrepreneur?->business?->business_name)
            ->modalIcon('heroicon-o-chat-bubble-left-ellipsis')
            ->modalIconColor('primary')
            // Encabezado y pie fijos: así el contenido usa todo el ancho y no queda corrido por el ícono.
            ->stickyModalHeader()
            ->stickyModalFooter()
            ->modalWidth('2xl')
            ->form(fn (PurchaseItem $record) => PurchaseForms::observation($record, PurchaseItems::canWriteObservation($record)))
            ->modalSubmitActionLabel('Agregar observación')
            ->modalSubmitAction(fn ($action, PurchaseItem $record) => PurchaseItems::canWriteObservation($record) ? $action->icon('heroicon-o-plus') : false)
            ->modalCancelActionLabel(fn (PurchaseItem $record) => PurchaseItems::canWriteObservation($record) ? 'Cancelar' : 'Cerrar')
            ->action(function (PurchaseItem $record, array $data) {
                abort_unless(PurchaseItems::canWriteObservation($record), 403);
                PurchaseItems::addObservation($record, $data['body']);
            })
            ->successNotificationTitle('Observación agregada')
            ->visible(fn (PurchaseItem $record) => $this->opensObservations($record));
    }

    /** Detalle: los ítems del emprendedor escogido. */
    private function itemsTable(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->query(fn () => PurchaseItem::query()
                ->where('entrepreneur_id', $this->entrepreneurId ?? 0)
                ->with(['unit', 'status', 'cases', 'entrepreneur'])
                ->withCount('observations'))
            ->heading('Ítems del emprendedor')
            ->defaultSort('id')
            ->paginated(false)
            ->emptyStateHeading('Este emprendedor aún no tiene ítems')
            ->emptyStateDescription('Usa "Agregar ítem" para registrar el primero.')
            ->headerActions([$this->exportAction()])
            ->columns([
                // Primera columna: clic en el ícono abre el hilo de observaciones del ítem.
                Tables\Columns\IconColumn::make('observations_count')->label('Observaciones')
                    ->icon(fn (PurchaseItem $record) => match (true) {
                        $record->observations_count > 0                => 'heroicon-o-chat-bubble-left-ellipsis',
                        PurchaseItems::canWriteObservation($record)    => 'heroicon-o-chat-bubble-left',
                        default                                        => 'heroicon-o-minus',
                    })
                    ->color(fn (PurchaseItem $record) => $record->observations_count > 0 ? 'primary' : 'gray')
                    ->action($this->observationAction())
                    ->tooltip(fn (PurchaseItem $record) => $this->opensObservations($record) ? 'Ver observaciones' : null)
                    ->disabledClick(fn (PurchaseItem $record) => ! $this->opensObservations($record))
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('id')->label('Ítem'),
                Tables\Columns\TextColumn::make('specification')->label('Especificaciones técnicas de la compra')->wrap()->limit(140),
                Tables\Columns\TextColumn::make('unit_label')->label('Uni. de medida')->state(fn (PurchaseItem $record) => $record->unit_label),
                Tables\Columns\TextColumn::make('quantity')->label('Cant'),
                Tables\Columns\TextColumn::make('unit_price')->label('Valor unitario')->formatStateUsing(fn ($state) => Money::format($state)),
                Tables\Columns\TextColumn::make('transport_cost')->label('Transporte')
                    ->formatStateUsing(fn ($state) => (float) $state > 0 ? Money::format($state) : '—'),
                Tables\Columns\TextColumn::make('budget')->label('Presupuesto por ítem')
                    ->state(fn (PurchaseItem $record) => $record->budget)
                    ->formatStateUsing(fn ($state) => Money::format($state))
                    ->weight('bold'),
            ])
            ->actions([
                Tables\Actions\Action::make('edit')
                    ->label('')
                    ->tooltip('Editar ítem')
                    ->icon('heroicon-o-pencil-square')
                    ->modalHeading(fn (PurchaseItem $record) => "Editar ítem {$record->id}")
                    ->modalDescription('Los cambios quedan en el historial y el valor original se conserva.')
                    ->modalWidth('5xl')
                    ->fillForm(fn (PurchaseItem $record) => [
                        'specification'     => $record->specification,
                        'unit_id'           => $record->unit_id,
                        'unit_other'        => $record->unit_other,
                        'quantity'          => $record->quantity,
                        'unit_price'        => $record->unit_price,
                        'transport_cost'    => $record->transport_cost,
                    ])
                    ->form(fn (PurchaseItem $record) => PurchaseForms::item($record, null))
                    ->modalSubmitActionLabel('Guardar ítem')
                    ->action(fn (PurchaseItem $record, array $data) => PurchaseItems::updateMatrix($record, $data))
                    ->successNotificationTitle('Ítem actualizado')
                    ->visible(fn () => $user->can('editPurchaseItem')),

                Tables\Actions\Action::make('delete')
                    ->label('')
                    ->tooltip('Eliminar ítem')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (PurchaseItem $record) => "¿Eliminar el ítem {$record->id}?")
                    ->modalDescription(fn (PurchaseItem $record) => $record->cases->isNotEmpty()
                        ? "También se eliminarán sus {$record->cases->count()} caso(s)."
                        : 'Queda registrado en el historial.')
                    ->action(fn (PurchaseItem $record) => PurchaseItems::delete($record))
                    ->successNotificationTitle('Ítem eliminado')
                    ->visible(fn () => $user->can('deletePurchaseItem')),
            ]);
    }
}
