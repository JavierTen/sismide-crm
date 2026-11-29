<?php

namespace App\Filament\Purchases;

use App\Models\EntityContact;
use App\Models\Entrepreneur;
use App\Models\PurchaseCase;
use App\Models\PurchaseCatalog;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Support\Purchases\Money;
use App\Support\Purchases\PurchaseEntrepreneurs;
use App\Support\Purchases\PurchaseItems;
use App\Support\Purchases\PurchaseSummary;
use Closure;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Support\RawJs;
use Illuminate\Support\HtmlString;

/**
 * Formularios del Módulo de Compras, compartidos entre la Matriz, el Control
 * General y Casos. Los campos siguen el anexo "Campos por módulo".
 */
class PurchaseForms
{
    /** Valor de un campo de pesos ("10.000.000" → 10000000). */
    public static function number(mixed $value): float
    {
        return (float) preg_replace('/[^\d]/', '', (string) $value);
    }

    /** Campo de pesos con separador de miles mientras se escribe. */
    public static function money(string $name, string $label): Forms\Components\TextInput
    {
        return Forms\Components\TextInput::make($name)
            ->label($label)
            ->prefix('$')
            // El valor guardado llega como "2500000.00": sin esto, el punto de los
            // decimales se toma como separador de miles y el valor queda ×100.
            ->formatStateUsing(fn ($state) => is_numeric($state) ? (string) (int) round((float) $state) : $state)
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.')
            ->numeric()
            ->inputMode('numeric');
    }

    // ── Matriz de adquisición ──────────────────────────────────────────────

    /**
     * Agregar / editar ítem: solo los datos del ítem. Los datos del emprendedor
     * se ven afuera, en su tarjeta; el ítem siempre es del emprendedor de la pantalla.
     *
     * @return array<int, Forms\Components\Component>
     */
    public static function item(?PurchaseItem $record, ?int $entrepreneurId): array
    {
        $entrepreneur = PurchaseEntrepreneurs::query()->find($record?->entrepreneur_id ?? $entrepreneurId);

        return [
            Forms\Components\Section::make('Datos del ítem')
                ->columns(4)
                ->schema([
                    Forms\Components\Textarea::make('specification')
                        ->label('Especificaciones técnicas de la compra')
                        ->placeholder('Marca, referencia, medidas, características')
                        ->rows(3)
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\Select::make('unit_id')
                        ->label('Uni. de medida')
                        ->options(fn () => PurchaseCatalog::options(PurchaseCatalog::UNIT, $record?->unit_id))
                        ->default(fn () => static::defaultUnitId())
                        ->selectablePlaceholder(false)
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('quantity')
                        ->label('Cant')
                        ->integer()
                        ->minValue(1)
                        ->default(1)
                        ->required()
                        ->live(debounce: 600),
                    static::money('unit_price', 'Valor unitario')->required()->minValue(1)->live(debounce: 600),
                    static::money('transport_cost', 'Transporte - envío')->default(0)->minValue(0)->live(debounce: 600),
                    Forms\Components\TextInput::make('unit_other')
                        ->label('¿Cuál unidad?')
                        ->placeholder('Ej: Bandeja, Bolsa, Galón de 5')
                        ->maxLength(60)
                        ->required(fn (Get $get) => static::isOtherUnit($get('unit_id')))
                        ->visible(fn (Get $get) => static::isOtherUnit($get('unit_id'))),
                    Forms\Components\Placeholder::make('item_budget')
                        ->label('Presupuesto por ítem')
                        ->columnSpanFull()
                        ->content(fn (Get $get) => new HtmlString('<span style="font-size:1.1rem;font-weight:700;">' . e(Money::format(PurchaseItem::budgetOf(
                            (int) $get('quantity'), static::number($get('unit_price')), static::number($get('transport_cost')),
                        ))) . '</span>')),
                    Forms\Components\Placeholder::make('available')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->content(fn (Get $get) => static::availability($entrepreneur, $record, $get))
                        ->visible(fn () => $entrepreneur && PurchaseEntrepreneurs::budget($entrepreneur) > 0),
                ]),

            Forms\Components\Section::make('Historial')
                ->visible($record !== null)
                ->collapsible()
                ->schema([
                    Forms\Components\Placeholder::make('original')
                        ->label('Valor original')
                        ->content(fn () => $record
                            ? "{$record->original_specification} · {$record->original_quantity} × " . Money::format($record->original_unit_price)
                                . ' + ' . Money::format($record->original_transport_cost) . ' = ' . Money::format($record->original_budget)
                            : ''),
                    Forms\Components\Placeholder::make('history')
                        ->hiddenLabel()
                        ->content(fn () => $record ? static::historyHtml($record) : ''),
                ]),
        ];
    }

    public static function defaultUnitId(): ?int
    {
        return PurchaseCatalog::ofType(PurchaseCatalog::UNIT)->where('name', 'Unidad')->value('id');
    }

    private static function isOtherUnit(mixed $unitId): bool
    {
        return filled($unitId) && (int) $unitId === PurchaseCatalog::idFor(PurchaseCatalog::UNIT, PurchaseCatalog::UNIT_OTHER);
    }

    /**
     * Disponible o alerta de presupuesto, calculado mientras se escribe (RN-12).
     * Solo cuando el emprendedor tiene presupuesto autorizado.
     */
    private static function availability(?Entrepreneur $e, ?PurchaseItem $record, Get $get): HtmlString|string
    {
        $authorized = $e ? PurchaseEntrepreneurs::budget($e) : 0.0;

        if (! $e || $authorized <= 0) {
            return '';
        }

        $others = $e->purchaseItems()->with('status')
            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
            ->get()
            ->reject(fn (PurchaseItem $i) => $i->hasStatus(PurchaseCatalog::STATUS_NOT_PURCHASED))
            ->sum(fn (PurchaseItem $i) => $i->budget);

        $counts = ! $record?->hasStatus(PurchaseCatalog::STATUS_NOT_PURCHASED);
        $total  = $others + ($counts ? PurchaseItem::budgetOf((int) $get('quantity'), static::number($get('unit_price')), static::number($get('transport_cost'))) : 0);

        if ($total > $authorized) {
            return new HtmlString('<div style="color:rgb(var(--warning-700));font-weight:600;">Revisión de presupuesto: los ítems sumarían '
                . e(Money::format($total)) . ' y el presupuesto autorizado es ' . e(Money::format($authorized))
                . ' (exceso de ' . e(Money::format($total - $authorized)) . '). Se puede guardar; quedará la alerta.</div>');
        }

        return 'Disponible: ' . Money::format($authorized - $total) . ' de ' . Money::format($authorized) . '.';
    }

    /**
     * Observaciones del gestor: el ítem, el gestor, el hilo de observaciones (de
     * la más reciente a la más antigua) y el campo para agregar una nueva.
     *
     * @return array<int, Forms\Components\Component>
     */
    public static function observation(PurchaseItem $item, bool $canWrite): array
    {
        $item->loadMissing(['entrepreneur.manager', 'entrepreneur.city', 'status', 'unit']);

        return [
            Forms\Components\Placeholder::make('context')
                ->hiddenLabel()
                ->content(view('filament.pages.purchases.observation-header', [
                    'item'         => $item,
                    'observations' => $item->observations()->with('user')->get(),
                ])),
            Forms\Components\Textarea::make('body')
                ->label('Nueva observación')
                ->placeholder('Ej: Revisar que la referencia coincida con la cotización aprobada.')
                ->rows(3)
                ->maxLength(2000)
                ->autosize()
                ->required()
                ->validationMessages(['required' => 'Escribe la observación antes de agregarla.'])
                ->visible($canWrite)
                ->helperText('Se agrega al hilo con tu nombre y la fecha; las anteriores no cambian. La última se ve en el Control General.'),
            // Tiene el permiso pero no es el gestor de este emprendedor: se le dice por qué no puede escribir.
            Forms\Components\Placeholder::make('only_manager')
                ->hiddenLabel()
                ->content('Solo ' . ($item->entrepreneur?->manager?->name ?? 'el gestor del emprendedor') . ', gestor de este emprendedor, puede agregar observaciones.')
                ->visible(! $canWrite && (bool) auth()->user()?->canAny(['writePurchaseObservation', 'writeAnyPurchaseObservation'])),
        ];
    }

    // ── Control General: seguimiento del ítem ──────────────────────────────

    /** @return array<int, Forms\Components\Component> */
    public static function tracking(PurchaseItem $item): array
    {
        return [
            Forms\Components\Section::make('Compra y entrega')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('buyer_id')
                        ->label('Comprador / auxiliar de abastecimiento')
                        ->options(fn () => EntityContact::buyerOptions($item->buyer_id))
                        ->searchable()
                        ->placeholder('Sin asignar')
                        ->helperText(fn () => EntityContact::buyerOptions() === [] ? 'No hay compradores: márcalos en Entidades → Actores / Contactos con "Comprador / auxiliar de abastecimiento".' : null),
                    Forms\Components\Select::make('status_id')
                        ->label('Estado')
                        ->options(fn () => PurchaseCatalog::options(PurchaseCatalog::ITEM_STATUS, $item->status_id))
                        ->required()
                        ->selectablePlaceholder(false),
                    Forms\Components\Placeholder::make('manager')
                        ->label('Gestor del emprendedor')
                        ->content($item->entrepreneur?->manager?->name ?? 'Sin gestor'),
                    Forms\Components\TextInput::make('solped')
                        ->label('# SOLPED')
                        ->maxLength(60)
                        ->rule(fn () => function (string $attribute, $value, Closure $fail) use ($item) {
                            if (filled($value) && PurchaseItems::solpedTaken(trim($value), $item->id)) {
                                $fail('Esta SOLPED ya está en otro ítem. No se puede repetir.');
                            }
                        }),
                    Forms\Components\TextInput::make('po_number')
                        ->label('# Orden de compra')
                        ->maxLength(60)
                        ->live(onBlur: true)
                        ->rule(fn (Get $get) => function (string $attribute, $value, Closure $fail) use ($get, $item) {
                            if (filled($value) && blank($get('supplier_id'))) {
                                $fail('Escoge el proveedor de esta O.C.');
                            }

                            if ($message = PurchaseItems::purchaseOrderConflict($value, (int) $get('supplier_id') ?: null, $item->id)) {
                                $fail($message);
                            }
                        }),
                    Forms\Components\TextInput::make('migo')->label('MIGO')->maxLength(60),
                    static::money('po_amount', 'Valor de este ítem en la O.C (incluido IVA)')
                        ->minValue(0)
                        ->helperText(fn () => $item->purchase_order_id
                            ? 'Todos los ítems de esta O.C suman ' . Money::format(PurchaseItems::purchaseOrderTotal($item->purchase_order_id)) . '. Compáralo con el documento de la orden.'
                            : 'Escribe lo que costó este ítem, no el total de la orden.'),
                    Forms\Components\DatePicker::make('po_sent_at')->label('Fecha envío de O.C')->native(false)->displayFormat('d/m/Y'),
                    Forms\Components\Select::make('supplier_id')
                        ->label('Proveedor seleccionado')
                        ->options(fn () => Supplier::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->live()
                        ->helperText(fn (Get $get) => ($s = Supplier::find($get('supplier_id'))) && $s->contact ? "Contacto: {$s->contact}" : null),
                    Forms\Components\TextInput::make('delivery_address')
                        ->label('Dirección de entrega o centro de acopio')
                        ->datalist(fn () => array_values(PurchaseCatalog::options(PurchaseCatalog::COLLECTION_CENTER)))
                        ->placeholder('Escribe o escoge')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('location')->label('Ubicación')->maxLength(255),
                    Forms\Components\DatePicker::make('negotiated_delivery_date')->label('Fecha de entrega negociada')->native(false)->displayFormat('d/m/Y'),
                    Forms\Components\Select::make('delivery_status_id')
                        ->label('Estado de entrega')
                        ->options(fn () => PurchaseCatalog::options(PurchaseCatalog::DELIVERY_STATUS, $item->delivery_status_id))
                        ->placeholder('Seleccionar'),
                    Forms\Components\Textarea::make('supply_notes')->label('Observ. área de abastecimiento')->rows(2),
                    Forms\Components\Textarea::make('purchasing_notes')->label('Observ. del técnico de compras')->rows(2),
                    Forms\Components\Placeholder::make('manager_notes')
                        ->label('Última observación del gestor')
                        ->content($item->manager_notes
                            ? $item->manager_notes . ' — ' . ($item->managerNotesBy?->name ?? '—') . ' · ' . $item->manager_notes_at?->format('d/m/Y')
                            : 'Sin observaciones. Se agregan desde la Matriz de adquisición.'),
                    Forms\Components\Placeholder::make('rules')
                        ->hiddenLabel()
                        ->columnSpanFull()
                        ->content('La SOLPED no se puede repetir. Una O.C puede cubrir varios ítems, incluso de varios emprendedores, pero de un solo proveedor.'),
                ]),
        ];
    }

    // ── Casos ──────────────────────────────────────────────────────────────

    /** @return array<int, Forms\Components\Component> */
    public static function purchaseCase(?PurchaseCase $case, ?PurchaseItem $item): array
    {
        $current = fn (Get $get): ?PurchaseItem => PurchaseItem::with(['entrepreneur.business', 'entrepreneur.city', 'status', 'purchaseOrder'])->find($get('purchase_item_id'));
        $entrepreneurId = $item?->entrepreneur_id ?? $case?->item?->entrepreneur_id;

        return [
            Forms\Components\Section::make('Datos del caso')
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('number')
                        ->label('N° de caso')
                        ->required()
                        ->maxLength(40)
                        ->rule(fn () => function (string $attribute, $value, Closure $fail) use ($case) {
                            if (filled($value) && PurchaseItems::caseNumberTaken($value, $case?->id)) {
                                $fail("El caso N° {$value} ya existe.");
                            }
                        }),
                    Forms\Components\Placeholder::make('entrepreneur')
                        ->label('Nombre del emprendedor')
                        ->content(fn (Get $get) => $current($get)?->entrepreneur?->full_name ?? '—'),
                    Forms\Components\Placeholder::make('business')
                        ->label('Emprendimiento · Municipio')
                        ->content(fn (Get $get) => ($i = $current($get))
                            ? ($i->entrepreneur?->business?->business_name ?? '—') . ' · ' . ($i->entrepreneur?->city?->name ?? '—')
                            : '—'),
                    Forms\Components\Select::make('purchase_item_id')
                        ->label('Artículo')
                        ->options(fn () => PurchaseItem::where('entrepreneur_id', $entrepreneurId)->orderBy('id')->get()
                            ->mapWithKeys(fn (PurchaseItem $i) => [$i->id => "{$i->id} · " . str($i->specification)->limit(60)]))
                        ->default($item?->id)
                        ->required()
                        ->live()
                        ->columnSpan(2),
                    Forms\Components\Select::make('buyer_id')
                        ->label('Comprador / auxiliar de abastecimiento')
                        ->options(fn () => EntityContact::buyerOptions($case?->buyer_id))
                        ->default($item?->buyer_id)
                        ->searchable()
                        ->placeholder('Sin asignar'),
                    Forms\Components\DatePicker::make('opened_at')->label('Fecha apertura caso')->default(today())->required()->native(false)->displayFormat('d/m/Y'),
                    Forms\Components\DatePicker::make('closed_at')->label('Fecha cierre del caso')->native(false)->displayFormat('d/m/Y')
                        ->helperText('Si se cierra sin fecha, se pone la de hoy.'),
                    Forms\Components\Select::make('status')
                        ->label('Estado del caso')
                        ->options(PurchaseCase::STATUSES)
                        ->default(PurchaseCase::OPEN)
                        ->required()
                        ->selectablePlaceholder(false),
                    Forms\Components\Textarea::make('request')->label('Petición')->rows(3)->columnSpanFull(),
                    Forms\Components\Textarea::make('solution')->label('Solución')->rows(3)->columnSpan(['default' => 3, 'lg' => 2]),
                    Forms\Components\Textarea::make('budget_note')->label('Nota del presupuesto')->rows(3),
                ]),

            // Historial: cada comunicación se agrega con autor y fecha; las anteriores no cambian.
            Forms\Components\Section::make('Comunicaciones / Comentarios / Observaciones')
                ->description('Cada comunicación queda en el historial del caso con quién la escribió y cuándo; no se edita ni se borra.')
                ->schema([
                    Forms\Components\Placeholder::make('communications_thread')
                        ->hiddenLabel()
                        ->content(fn () => view('filament.pages.purchases.thread', [
                            'entries'  => $case->communications()->with('user')->get(),
                            'title'    => 'Historial',
                            'singular' => 'comunicación',
                            'plural'   => 'comunicaciones',
                            'empty'    => 'Aún no hay comunicaciones en este caso.',
                        ]))
                        ->visible($case !== null),
                    Forms\Components\Textarea::make('new_communication')
                        ->label($case ? 'Nueva comunicación' : 'Primera comunicación')
                        ->placeholder('Ej: Llamada con el proveedor: confirma el despacho para la primera semana de diciembre.')
                        ->rows(3)
                        ->autosize()
                        ->maxLength(2000)
                        ->dehydrateStateUsing(fn (?string $state) => trim((string) $state) ?: null)
                        ->helperText('Opcional. Se agrega al historial con tu nombre y la fecha al guardar el caso.'),
                ]),

            Forms\Components\Section::make('Datos del ítem')
                ->description('Estos datos se editan en el Control General.')
                ->columns(4)
                ->schema([
                    Forms\Components\Placeholder::make('item_solped')->label('SOLPED')->content(fn (Get $get) => $current($get)?->solped ?? '—'),
                    Forms\Components\Placeholder::make('item_po')->label('Orden de compra (O.C)')->content(fn (Get $get) => $current($get)?->purchaseOrder?->number ?? '—'),
                    Forms\Components\Placeholder::make('item_migo')->label('MIGO')->content(fn (Get $get) => $current($get)?->migo ?? '—'),
                    Forms\Components\Placeholder::make('item_status')->label('Estado del pedido')->content(fn (Get $get) => $current($get)?->status?->name ?? '—'),
                ]),
        ];
    }

    // ── Historial ──────────────────────────────────────────────────────────

    public static function historyHtml(PurchaseItem $item): HtmlString
    {
        $rows = $item->histories()->with('user')->get()->map(fn ($h) => '<li style="display:flex;gap:.6rem;padding:.35rem 0;">'
            . '<span style="width:.5rem;height:.5rem;border-radius:9999px;background:rgb(var(--primary-600));margin-top:.45rem;flex:none;"></span>'
            . '<span><strong>' . e($h->description) . '</strong><br><span style="font-size:.8rem;opacity:.7;">'
            . e($h->user?->name ?? 'Sistema') . ' · ' . e($h->created_at?->format('d/m/Y H:i')) . '</span></span></li>')
            ->implode('');

        return new HtmlString($rows !== '' ? "<ul style=\"list-style:none;margin:0;padding:0;\">{$rows}</ul>" : 'Sin movimientos.');
    }

    /** Tarjeta del emprendedor: datos y cálculos (RF-05). */
    public static function summaryFor(?Entrepreneur $e): ?array
    {
        if (! $e) {
            return null;
        }

        return [
            'profile' => PurchaseEntrepreneurs::profile($e),
            ...PurchaseSummary::forModel($e),
        ];
    }
}
