<?php

namespace App\Filament\Resources\PurchaseItemResource\RelationManagers;

use App\Filament\Purchases\PurchaseForms;
use App\Models\PurchaseCase;
use App\Support\Purchases\PurchaseItems;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Casos del ítem: agregar, editar y eliminar desde el seguimiento. */
class CasesRelationManager extends RelationManager
{
    protected static string $relationship = 'cases';

    protected static ?string $title = 'Casos del ítem';

    protected static ?string $modelLabel = 'caso';

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('listPurchaseControl') ?? false;
    }

    public function form(Form $form): Form
    {
        return $form->schema(PurchaseForms::purchaseCase($form->getRecord(), $this->getOwnerRecord()));
    }

    public function table(Table $table): Table
    {
        $user = auth()->user();

        return $table
            ->recordTitleAttribute('number')
            ->emptyStateHeading('Sin casos')
            ->emptyStateDescription('Los casos se usan solo cuando hace falta una validación del equipo.')
            ->columns([
                Tables\Columns\TextColumn::make('number')->label('N° de caso')->weight('bold'),
                Tables\Columns\TextColumn::make('request')->label('Petición')->limit(80)->placeholder('Sin petición'),
                Tables\Columns\TextColumn::make('buyer.name')->label('Comprador / auxiliar')->placeholder('—'),
                Tables\Columns\TextColumn::make('opened_at')->label('Apertura')->date('d/m/Y'),
                Tables\Columns\TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state) => PurchaseCase::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => $state === PurchaseCase::CLOSED ? 'success' : 'warning'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->modalHeading('Agregar caso')
                    ->modalWidth('5xl')
                    ->fillForm(fn () => [
                        'purchase_item_id' => $this->getOwnerRecord()->id,
                        'buyer_id'         => $this->getOwnerRecord()->buyer_id,
                        'opened_at'        => today(),
                        'status'           => PurchaseCase::OPEN,
                    ])
                    ->using(fn (array $data) => PurchaseItems::saveCase(null, $data))
                    ->createAnother(false)
                    ->modalSubmitActionLabel('Guardar caso')
                    ->successNotificationTitle('Caso guardado')
                    ->visible(fn () => $user->can('createPurchaseCase')),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('')
                    ->tooltip('Editar caso')
                    ->modalHeading(fn (PurchaseCase $record) => "Caso N° {$record->number}")
                    ->modalWidth('5xl')
                    ->using(fn (PurchaseCase $record, array $data) => PurchaseItems::saveCase($record, $data))
                    ->successNotificationTitle('Caso guardado')
                    ->visible(fn () => $user->can('editPurchaseCase')),
                Tables\Actions\DeleteAction::make()
                    ->label('')
                    ->tooltip('Eliminar caso')
                    ->modalHeading(fn (PurchaseCase $record) => "¿Eliminar el caso N° {$record->number}?")
                    ->using(fn (PurchaseCase $record) => PurchaseItems::deleteCase($record))
                    ->successNotificationTitle('Caso eliminado')
                    ->visible(fn () => $user->can('deletePurchaseCase')),
            ]);
    }
}
