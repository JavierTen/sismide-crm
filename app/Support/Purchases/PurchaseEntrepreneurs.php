<?php

namespace App\Support\Purchases;

use App\Models\Entrepreneur;
use App\Models\PurchaseProgram;
use App\Scopes\YearColumnScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Emprendedores del Módulo de Compras: los habilitados desde el Consolidado de
 * Evaluaciones en el año que se está consultando. Sus datos (emprendimiento,
 * C.C, contacto, tipo, municipio, gestor) se leen del sistema, no se copian.
 */
class PurchaseEntrepreneurs
{
    /** Tipos de emprendimiento de la caracterización. */
    public const TYPES = [
        'individual'  => 'Individual',
        'associative' => 'Asociativo',
    ];

    public static function query(): Builder
    {
        return Entrepreneur::query()
            ->whereHas('businessPlan', fn (Builder $q) => $q->whereNotNull('purchase_enabled_at'))
            ->with(['business', 'city', 'manager', 'characterizations']);
    }

    /** Habilitados de un año, sin importar el año que se está consultando. */
    public static function ofYear(int $year): Collection
    {
        return Entrepreneur::withoutGlobalScope(YearColumnScope::class)
            ->whereYear('entrepreneurs.created_at', $year)
            ->whereHas('businessPlan', fn (Builder $q) => $q->withoutGlobalScope(YearColumnScope::class)->whereNotNull('purchase_enabled_at'))
            ->with(['characterizations' => fn ($q) => $q->withoutGlobalScope(YearColumnScope::class)])
            ->get();
    }

    /** Tipo de emprendimiento (individual / associative) o null si no tiene caracterización. */
    public static function type(Entrepreneur $e): ?string
    {
        $type = $e->characterizations->first()?->business_type;

        return array_key_exists((string) $type, self::TYPES) ? $type : null;
    }

    /**
     * Presupuesto autorizado: el de su tipo en el año del emprendedor, según
     * Gestión Tipos → Presupuestos de compras. No se escribe por emprendedor.
     */
    public static function budget(Entrepreneur $e): float
    {
        return (float) PurchaseProgram::forYear($e->created_at?->year)?->budgetFor(static::type($e));
    }

    /** @return Collection<int, Entrepreneur> ordenados por emprendimiento */
    public static function all(): Collection
    {
        return static::query()->get()->sortBy(fn (Entrepreneur $e) => mb_strtoupper((string) $e->business?->business_name))->values();
    }

    /** @return array<int, string> "EMPRENDIMIENTO (Municipio · Gestor)" */
    public static function options(): array
    {
        return static::all()
            ->mapWithKeys(fn (Entrepreneur $e) => [$e->id => static::label($e)])
            ->all();
    }

    public static function isEnabled(?int $entrepreneurId): bool
    {
        return $entrepreneurId !== null && static::query()->whereKey($entrepreneurId)->exists();
    }

    public static function label(Entrepreneur $e): string
    {
        return sprintf('%s (%s · %s)', $e->business?->business_name ?? $e->full_name, $e->city?->name ?? '—', $e->manager?->name ?? 'Sin gestor');
    }

    /**
     * Datos del emprendedor tal como están en el sistema.
     *
     * @return array{business: string, name: string, document: string, contact: string, type: string, city: string, manager: string}
     */
    public static function profile(Entrepreneur $e): array
    {
        return [
            'business' => $e->business?->business_name ?? '—',
            'name'     => $e->full_name ?? '—',
            'document' => $e->document_number ?? '—',
            'contact'  => $e->phone ?: ($e->email ?: '—'),
            'type'     => self::TYPES[static::type($e)] ?? 'Sin caracterización',
            'city'     => $e->city?->name ?? '—',
            'manager'  => $e->manager?->name ?? 'Sin gestor',
        ];
    }
}
