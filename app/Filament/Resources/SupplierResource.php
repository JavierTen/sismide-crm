<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Entrepreneur;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Support\Purchases\Money;
use App\Support\YearContext;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * 4. Proveedores: catálogo único. El acumulado y el % de participación se
 * calculan con el valor O.C de sus ítems del año consultado.
 */
class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static ?string $slug = 'compras/proveedores';

    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationGroup = 'Módulo de Compras';

    protected static ?string $navigationLabel = 'Proveedores';

    protected static ?string $modelLabel = 'Proveedor';

    protected static ?string $pluralModelLabel = 'Proveedores';

    protected static ?int $navigationSort = 4;

    private static ?float $totalPurchases = null;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('listSuppliers') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('createSupplier') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('editSupplier') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('deleteSupplier') ?? false;
    }

    /** Ítems del año consultado (el filtro por año va por el emprendedor). */
    private static function yearItems(): Builder
    {
        return PurchaseItem::query()->whereIn('entrepreneur_id', Entrepreneur::query()->select('entrepreneurs.id'));
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->addSelect([
            'purchases_total' => static::yearItems()
                ->selectRaw('COALESCE(SUM(po_amount), 0)')
                ->whereColumn('purchase_items.supplier_id', 'suppliers.id'),
        ]);
    }

    private static function totalPurchases(): float
    {
        return static::$totalPurchases ??= (float) static::yearItems()->sum('po_amount');
    }

    /** Compras del año del proveedor, para la tarjeta de "Editar proveedor". */
    private static function summary(Supplier $record): array
    {
        $items = static::yearItems()->where('supplier_id', $record->id);
        $total = (float) (clone $items)->sum('po_amount');

        return [
            'items'         => (clone $items)->count(),
            'entrepreneurs' => (clone $items)->distinct()->count('entrepreneur_id'),
            'total'         => $total,
            'share'         => static::totalPurchases() > 0 ? $total / static::totalPurchases() : 0,
            'year'          => YearContext::effectiveYear(),
        ];
    }

    /** Valores ya escritos en otros proveedores, como sugerencias del campo. */
    private static function suggestions(string $column): array
    {
        return Supplier::query()->whereNotNull($column)->where($column, '!=', '')
            ->distinct()->orderBy($column)->pluck($column)->all();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('summary')
                ->hiddenLabel()
                ->content(fn (Supplier $record) => view('filament.pages.purchases.supplier-summary', ['summary' => static::summary($record)]))
                ->visibleOn('edit')
                ->columnSpanFull(),
            Forms\Components\TextInput::make('name')
                ->label('Nombre del proveedor')
                ->prefixIcon('heroicon-o-building-storefront')
                ->placeholder('Ej: Distribuidora El Progreso S.A.S.')
                ->helperText('Nombre comercial o razón social. No se puede repetir.')
                ->required()
                ->maxLength(190)
                ->unique(ignoreRecord: true)
                ->validationMessages(['unique' => 'Ese proveedor ya está registrado.'])
                ->columnSpanFull(),
            Forms\Components\TextInput::make('contact')
                ->label('Datos de contacto')
                ->prefixIcon('heroicon-o-phone')
                ->placeholder('Persona que atiende, teléfono o correo')
                ->maxLength(255)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('location')
                ->label('Ubicación')
                ->prefixIcon('heroicon-o-map-pin')
                ->placeholder('Ej: Santa Marta')
                ->datalist(fn () => static::suggestions('location'))
                ->maxLength(255),
            Forms\Components\TextInput::make('region')
                ->label('Región')
                ->prefixIcon('heroicon-o-globe-americas')
                ->placeholder('Ej: Caribe')
                ->datalist(fn () => static::suggestions('region'))
                ->maxLength(255),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->emptyStateHeading('Aún no hay proveedores registrados')
            ->emptyStateDescription('El acumulado y el % de participación se calculan solos.')
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Proveedor')->weight('bold')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('contact')->label('Datos de contacto')->placeholder('—'),
                Tables\Columns\TextColumn::make('location')->label('Ubicación')->placeholder('—'),
                Tables\Columns\TextColumn::make('region')->label('Región')->placeholder('—'),
                Tables\Columns\TextColumn::make('purchases_total')->label('Acumulado de compras')
                    ->formatStateUsing(fn ($state) => Money::format($state))->sortable()->alignEnd(),
                Tables\Columns\TextColumn::make('share')->label('% Participación')
                    ->state(fn (Supplier $record) => static::totalPurchases() > 0 ? (float) $record->purchases_total / static::totalPurchases() : 0)
                    ->formatStateUsing(fn ($state) => Money::percent((float) $state))
                    ->alignEnd(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('')
                    ->tooltip('Editar proveedor')
                    ->modalHeading('Editar proveedor')
                    ->modalDescription(fn (Supplier $record) => $record->name)
                    ->modalIcon('heroicon-o-building-storefront')
                    ->modalIconColor('primary')
                    ->stickyModalHeader()
                    ->stickyModalFooter()
                    ->modalWidth('2xl')
                    ->modalSubmitAction(fn ($action) => $action->label('Guardar cambios')->icon('heroicon-o-check'))
                    ->successNotificationTitle('Proveedor actualizado'),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Eliminar proveedor')
                    ->before(function (Supplier $record, Tables\Actions\DeleteAction $action) {
                        // No se elimina un proveedor con ítems (RN-15).
                        if ($record->itemsCount() > 0) {
                            Notification::make()->danger()->title('No se puede eliminar: el proveedor tiene ítems asociados')->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSuppliers::route('/'),
        ];
    }
}
