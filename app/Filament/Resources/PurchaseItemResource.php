<?php

namespace App\Filament\Resources;

use App\Filament\Purchases\PurchaseForms;
use App\Filament\Resources\PurchaseItemResource\Pages;
use App\Filament\Resources\PurchaseItemResource\RelationManagers;
use App\Models\PurchaseItem;
use Filament\Forms\Form;
use Filament\Resources\Resource;

/**
 * Seguimiento de un ítem de compra (Control General → Editar). No tiene menú
 * propio: se abre desde la tabla del Control General.
 */
class PurchaseItemResource extends Resource
{
    protected static ?string $model = PurchaseItem::class;

    protected static ?string $slug = 'compras/items';

    protected static ?string $modelLabel = 'Ítem de compra';

    protected static ?string $pluralModelLabel = 'Ítems de compra';

    protected static bool $shouldRegisterNavigation = false;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('listPurchaseControl') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('editPurchaseControl') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema(PurchaseForms::tracking($form->getRecord()));
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\CasesRelationManager::class,
            RelationManagers\HistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPurchaseItems::route('/'),
            'edit'  => Pages\EditPurchaseItem::route('/{record}/editar'),
        ];
    }
}
