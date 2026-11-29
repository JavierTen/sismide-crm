<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PurchaseCatalogResource\Pages;
use App\Models\PurchaseCatalog;
use App\Models\PurchaseItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Catálogos del Módulo de Compras, configurables sin cambiar código (RNF-10):
 * estados del ítem, estados de entrega, unidades de medida y centros de acopio.
 */
class PurchaseCatalogResource extends Resource
{
    protected static ?string $model = PurchaseCatalog::class;

    protected static ?string $slug = 'compras/catalogos';

    protected static ?string $navigationIcon = 'heroicon-o-list-bullet';

    protected static ?string $navigationGroup = 'Gestión Tipos';

    protected static ?string $navigationLabel = 'Catálogos de compras';

    protected static ?int $navigationSort = 90;

    protected static ?string $modelLabel = 'Valor de catálogo';

    protected static ?string $pluralModelLabel = 'Catálogos de compras';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('managePurchaseSettings') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('type')
                ->label('Catálogo')
                ->options(PurchaseCatalog::TYPES)
                ->required()
                ->disabledOn('edit'),
            Forms\Components\TextInput::make('name')
                ->label('Nombre')
                ->required()
                ->maxLength(120)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn ($rule, Forms\Get $get) => $rule->where('type', $get('type')))
                ->validationMessages(['unique' => 'Ese valor ya existe en el catálogo.']),
            Forms\Components\TextInput::make('sort')->label('Orden')->integer()->minValue(0)->default(0),
            Forms\Components\Toggle::make('is_active')->label('Activo')->default(true)
                ->helperText('Los valores inactivos no aparecen en las listas, pero los ítems que ya los usan los conservan.'),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->defaultGroup('type')
            ->groups([
                Tables\Grouping\Group::make('type')->label('Catálogo')
                    ->getTitleFromRecordUsing(fn (PurchaseCatalog $record) => PurchaseCatalog::TYPES[$record->type] ?? $record->type),
            ])
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nombre')->searchable(),
                Tables\Columns\TextColumn::make('sort')->label('Orden'),
                Tables\Columns\IconColumn::make('is_active')->label('Activo')->boolean(),
                Tables\Columns\TextColumn::make('code')->label('Uso')
                    ->state(fn (PurchaseCatalog $record) => $record->isSystem() ? 'Del sistema' : null)
                    ->badge()->color('gray')->placeholder('—')
                    ->tooltip(fn (PurchaseCatalog $record) => $record->isSystem() ? 'Lo usan los cálculos del módulo: se puede renombrar, no eliminar.' : null),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label('Catálogo')->options(PurchaseCatalog::TYPES),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label('')->tooltip('Editar'),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Eliminar')
                    ->visible(fn (PurchaseCatalog $record) => ! $record->isSystem())
                    ->before(function (PurchaseCatalog $record, Tables\Actions\DeleteAction $action) {
                        $used = PurchaseItem::withTrashed()
                            ->where(fn ($q) => $q->where('unit_id', $record->id)->orWhere('status_id', $record->id)->orWhere('delivery_status_id', $record->id))
                            ->exists();

                        if ($used) {
                            Notification::make()->danger()->title('No se puede eliminar: hay ítems que lo usan. Desactívalo en su lugar.')->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePurchaseCatalogs::route('/'),
        ];
    }
}
