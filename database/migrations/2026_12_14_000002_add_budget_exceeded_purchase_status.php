<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Estado del ítem "PRESUPUESTO EXCEDIDO", de último en la lista. Funciona como
 * "NO SE COMPRA": el ítem no cuenta en el presupuesto en ítems y queda como
 * terminado. Si alguien ya lo había creado a mano en el catálogo, se le pone el
 * código para que el sistema lo reconozca.
 */
return new class extends Migration
{
    private const CODE = 'budget_exceeded';
    private const NAME = 'PRESUPUESTO EXCEDIDO';

    public function up(): void
    {
        $existing = DB::table('purchase_catalogs')->where('type', 'item_status')->where('name', self::NAME)->first();
        $lastSort = (int) DB::table('purchase_catalogs')->where('type', 'item_status')->max('sort');

        if ($existing) {
            DB::table('purchase_catalogs')->where('id', $existing->id)->update([
                'code'       => self::CODE,
                'sort'       => $existing->sort >= $lastSort ? $existing->sort : $lastSort + 1,
                'is_active'  => true,
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('purchase_catalogs')->insert([
            'type'       => 'item_status',
            'code'       => self::CODE,
            'name'       => self::NAME,
            'sort'       => $lastSort + 1,
            'is_active'  => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Si hay ítems con este estado, solo se le quita el código para no perderlos. */
    public function down(): void
    {
        $row = DB::table('purchase_catalogs')->where('type', 'item_status')->where('code', self::CODE)->first();

        if (! $row) {
            return;
        }

        $inUse = DB::table('purchase_items')->where('status_id', $row->id)->exists();

        $inUse
            ? DB::table('purchase_catalogs')->where('id', $row->id)->update(['code' => null])
            : DB::table('purchase_catalogs')->where('id', $row->id)->delete();
    }
};
