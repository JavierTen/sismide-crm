<?php

namespace App\Filament\Resources;

use App\Filament\Purchases\PurchaseForms;
use App\Filament\Resources\PurchaseProgramResource\Pages;
use App\Models\PurchaseProgram;
use App\Support\Purchases\Money;
use App\Support\Purchases\PurchaseSummary;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Presupuestos de compras por año: el total del programa (por ejemplo, Cohorte
 * VI en 2026: $250.000.000) y cuánto tiene cada emprendimiento individual y
 * cada asociativo. Configurable sin cambiar código (RNF-10).
 */
class PurchaseProgramResource extends Resource
{
    protected static ?string $model = PurchaseProgram::class;

    protected static ?string $slug = 'compras/presupuestos';

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Gestión Tipos';

    protected static ?string $navigationLabel = 'Presupuestos de compras';

    protected static ?int $navigationSort = 91;

    protected static ?string $modelLabel = 'Presupuesto de compras';

    protected static ?string $pluralModelLabel = 'Presupuestos de compras';

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('managePurchaseSettings') ?? false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('year')
                ->label('Año')
                ->prefixIcon('heroicon-o-calendar')
                ->integer()
                ->minValue(2020)
                ->maxValue(2100)
                ->required()
                ->unique(ignoreRecord: true)
                ->validationMessages(['unique' => 'Ese año ya está configurado.'])
                ->live(onBlur: true),
            Forms\Components\TextInput::make('name')
                ->label('Nombre')
                ->prefixIcon('heroicon-o-tag')
                ->placeholder('Ej: Cohorte VI')
                ->required()
                ->maxLength(120),
            PurchaseForms::money('total_budget', 'Total del programa')
                ->helperText('Tope del año: se compara con lo comprometido.')
                ->required()
                ->minValue(1)
                ->live(debounce: 600)
                ->columnSpanFull(),
            PurchaseForms::money('individual_budget', 'Por emprendimiento individual')
                ->helperText('Cada emprendimiento individual habilitado tiene este presupuesto.')
                ->required()
                ->minValue(1)
                ->live(debounce: 600),
            PurchaseForms::money('associative_budget', 'Por emprendimiento asociativo')
                ->helperText('Cada emprendimiento asociativo habilitado tiene este presupuesto.')
                ->required()
                ->minValue(1)
                ->live(debounce: 600),
            // Se recalcula mientras se escriben los valores.
            Forms\Components\Placeholder::make('commitment')
                ->hiddenLabel()
                ->columnSpanFull()
                ->visible(fn (Get $get) => (int) $get('year') >= 2020)
                ->content(function (Get $get) {
                    $program = new PurchaseProgram([
                        'year'               => (int) $get('year'),
                        'total_budget'       => PurchaseForms::number($get('total_budget')),
                        'individual_budget'  => PurchaseForms::number($get('individual_budget')),
                        'associative_budget' => PurchaseForms::number($get('associative_budget')),
                    ]);

                    return view('filament.pages.purchases.program-commitment', ['program' => $program, 'c' => PurchaseSummary::commitment($program)]);
                }),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $cache      = [];
        $commitment = function (PurchaseProgram $record) use (&$cache): array {
            return $cache[$record->id] ??= PurchaseSummary::commitment($record);
        };
        $money = fn ($state) => Money::format($state);

        return $table
            ->defaultSort('year', 'desc')
            ->emptyStateHeading('Aún no hay presupuestos de compras')
            ->emptyStateDescription('Cada año lleva el total del programa y el presupuesto por emprendimiento individual y asociativo.')
            ->columns([
                Tables\Columns\TextColumn::make('year')->label('Año')->weight('bold'),
                Tables\Columns\TextColumn::make('name')->label('Nombre'),
                Tables\Columns\TextColumn::make('total_budget')->label('Total del programa')->formatStateUsing($money)->alignEnd(),
                Tables\Columns\TextColumn::make('individual_budget')->label('Por individual')->formatStateUsing($money)->alignEnd(),
                Tables\Columns\TextColumn::make('associative_budget')->label('Por asociativo')->formatStateUsing($money)->alignEnd(),
                Tables\Columns\TextColumn::make('enabled')->label('Habilitados')
                    ->state(fn (PurchaseProgram $record) => $commitment($record)['individual'] . ' ind. · ' . $commitment($record)['associative'] . ' asoc.'),
                Tables\Columns\TextColumn::make('committed')->label('Comprometido')
                    ->state(fn (PurchaseProgram $record) => $commitment($record)['committed'])
                    ->formatStateUsing($money)
                    ->color(fn (PurchaseProgram $record) => $commitment($record)['over'] > 0 ? 'danger' : null)
                    ->tooltip(fn (PurchaseProgram $record) => $commitment($record)['over'] > 0
                        ? 'Supera el total del programa en ' . Money::format($commitment($record)['over'])
                        : null)
                    ->alignEnd(),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('')
                    ->tooltip('Editar')
                    ->modalHeading(fn (PurchaseProgram $record) => "Presupuesto de compras {$record->year}")
                    ->modalDescription(fn (PurchaseProgram $record) => $record->name)
                    ->modalIcon('heroicon-o-banknotes')
                    ->modalIconColor('primary')
                    ->stickyModalHeader()
                    ->stickyModalFooter()
                    ->modalWidth('2xl')
                    ->modalSubmitAction(fn ($action) => $action->label('Guardar cambios')->icon('heroicon-o-check'))
                    ->successNotificationTitle('Presupuesto actualizado'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePurchasePrograms::route('/'),
        ];
    }
}
