<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Unidad de medida "Otro": al escogerla se escribe cuál es.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->string('unit_other', 60)->nullable()->after('unit_id');
        });

        $sort = (int) DB::table('purchase_catalogs')->where('type', 'unit')->max('sort') + 1;

        DB::table('purchase_catalogs')->updateOrInsert(
            ['type' => 'unit', 'code' => 'other'],
            ['name' => 'Otro', 'sort' => $sort, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        DB::table('purchase_catalogs')->where('type', 'unit')->where('code', 'other')->delete();

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('unit_other');
        });
    }
};
