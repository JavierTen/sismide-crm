<?php

namespace App\Models;

use App\Traits\LogsModelActivity;
use App\Traits\TracksUpdatedBy;
use Illuminate\Database\Eloquent\Model;

/**
 * Presupuesto de compras de un año: el total del programa (por ejemplo,
 * Cohorte VI en 2026) y cuánto tiene cada emprendimiento según su tipo.
 */
class PurchaseProgram extends Model
{
    use LogsModelActivity, TracksUpdatedBy;

    /** Columna del presupuesto según el tipo de emprendimiento de la caracterización. */
    public const BUDGET_BY_TYPE = [
        'individual'  => 'individual_budget',
        'associative' => 'associative_budget',
    ];

    protected $fillable = ['year', 'name', 'total_budget', 'individual_budget', 'associative_budget', 'updated_by_id'];

    protected $casts = [
        'year'               => 'integer',
        'total_budget'       => 'decimal:2',
        'individual_budget'  => 'decimal:2',
        'associative_budget' => 'decimal:2',
    ];

    /** @var array<int, self|null> programas ya leídos en esta petición, por año */
    private static array $byYear = [];

    protected static function booted(): void
    {
        static::saved(fn () => static::$byYear = []);
        static::deleted(fn () => static::$byYear = []);
    }

    public static function forYear(?int $year): ?self
    {
        if ($year === null) {
            return null;
        }

        if (! array_key_exists($year, static::$byYear)) {
            static::$byYear[$year] = static::query()->where('year', $year)->first();
        }

        return static::$byYear[$year];
    }

    /** Total del programa del año; con "todos los años", la suma de todos. */
    public static function totalFor(?int $year): float
    {
        return (float) static::query()->when($year, fn ($q) => $q->where('year', $year))->sum('total_budget');
    }

    /** Presupuesto de cada emprendimiento del tipo dado; sin tipo, $0. */
    public function budgetFor(?string $type): float
    {
        $column = self::BUDGET_BY_TYPE[$type] ?? null;

        return $column ? (float) $this->{$column} : 0.0;
    }

    /**
     * Aviso cuando el año no tiene presupuestos configurados (los autorizados
     * quedan en $0). Con "todos los años" no se avisa.
     */
    public static function missingBudgetsNotice(?int $year): ?string
    {
        if ($year === null) {
            return null;
        }

        $program = static::forYear($year);
        $missing = collect(['individual' => 'individual', 'associative' => 'asociativo'])
            ->filter(fn ($label, $type) => ! $program || $program->budgetFor($type) <= 0)
            ->values();

        if ($missing->isEmpty()) {
            return null;
        }

        return "Falta configurar el presupuesto por emprendimiento {$missing->implode(' y ')} de {$year} en Gestión Tipos → Presupuestos de compras. "
            . 'Mientras tanto, esos emprendedores tienen $0 de presupuesto autorizado.';
    }
}
