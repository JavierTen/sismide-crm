<?php

namespace App\Filament\Resources\PurchaseItemResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** Historial del ítem: solo consulta; nadie lo edita ni lo borra (RNF-03). */
class HistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    protected static ?string $title = 'Historial';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('listPurchaseControl') ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->paginated([25, 50, 100])
            ->columns([
                Tables\Columns\TextColumn::make('description')->label('Qué cambió')->wrap(),
                Tables\Columns\TextColumn::make('case_number')->label('Caso')->placeholder('—'),
                Tables\Columns\TextColumn::make('user.name')->label('Usuario')->placeholder('Sistema'),
                Tables\Columns\TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i'),
            ]);
    }
}
