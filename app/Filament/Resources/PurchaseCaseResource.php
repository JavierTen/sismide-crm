<?php

namespace App\Filament\Resources;

use App\Filament\Purchases\PurchaseForms;
use App\Filament\Resources\PurchaseCaseResource\Pages;
use App\Models\Entrepreneur;
use App\Models\PurchaseCase;
use App\Support\Purchases\PurchaseItems;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * 3. Casos: validaciones del equipo sobre un ítem. Se crean desde el Control
 * General; aquí se listan, editan y eliminan.
 */
class PurchaseCaseResource extends Resource
{
    protected static ?string $model = PurchaseCase::class;

    protected static ?string $slug = 'compras/casos';

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'Módulo de Compras';

    protected static ?string $navigationLabel = 'Casos';

    protected static ?string $modelLabel = 'Caso';

    protected static ?string $pluralModelLabel = 'Casos';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('listPurchaseCases') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('editPurchaseCase') ?? false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('deletePurchaseCase') ?? false;
    }

    /** Casos de los ítems del año que se está consultando. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('item', fn (Builder $q) => $q->whereIn('entrepreneur_id', Entrepreneur::query()->select('entrepreneurs.id')))
            ->with(['item.entrepreneur.business', 'item.entrepreneur.city', 'item.status', 'buyer']);
    }

    public static function form(Form $form): Form
    {
        $record = $form->getRecord();

        return $form->schema(PurchaseForms::purchaseCase($record, $record?->item));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('opened_at', 'desc')
            ->emptyStateHeading('No hay casos')
            ->emptyStateDescription('Se agregan desde el Control General con el botón "Agregar caso".')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('N° de caso')->weight('bold')->searchable(),
                Tables\Columns\TextColumn::make('item.entrepreneur.full_name')->label('Emprendedor')->wrap(),
                Tables\Columns\TextColumn::make('item.entrepreneur.business.business_name')->label('Emprendimiento')->wrap(),
                Tables\Columns\TextColumn::make('item.entrepreneur.city.name')->label('Municipio'),
                Tables\Columns\TextColumn::make('article')->label('Artículo')
                    ->state(fn (PurchaseCase $record) => $record->item ? "{$record->item->id} · " . str($record->item->specification)->limit(60) : '—')
                    ->wrap(),
                Tables\Columns\TextColumn::make('buyer.name')->label('Comprador / auxiliar de abastecimiento')->placeholder('—'),
                Tables\Columns\TextColumn::make('opened_at')->label('Fecha apertura')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('status')->label('Estado del caso')->badge()
                    ->formatStateUsing(fn (string $state) => PurchaseCase::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === PurchaseCase::CLOSED ? 'success' : 'warning'),
                Tables\Columns\TextColumn::make('item.status.name')->label('Estado del pedido')->badge()->color('gray'),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('')->tooltip('Editar caso'),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Eliminar caso')
                    ->modalHeading(fn (PurchaseCase $record) => "¿Eliminar el caso N° {$record->number}?")
                    ->using(fn (PurchaseCase $record) => PurchaseItems::deleteCase($record))
                    ->successNotificationTitle('Caso eliminado'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseCases::route('/'),
            'edit'  => Pages\EditPurchaseCase::route('/{record}/editar'),
        ];
    }
}
