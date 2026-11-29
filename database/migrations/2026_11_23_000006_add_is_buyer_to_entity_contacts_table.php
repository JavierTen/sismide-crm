<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El comprador / auxiliar de abastecimiento es un actor (contacto) de una
 * entidad del módulo Entidades, marcado con esta casilla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('entity_contacts', function (Blueprint $table) {
            $table->boolean('is_buyer')->default(false)->after('is_primary_contact')
                ->comment('Comprador / auxiliar de abastecimiento del Módulo de Compras');
        });

        // Bases donde el comprador apuntaba a la entidad (versión anterior del
        // módulo, nunca publicada): ahora apunta al contacto.
        foreach (['purchase_items', 'purchase_cases'] as $table) {
            $fk = DB::selectOne(
                "SELECT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = 'buyer_id' AND REFERENCED_TABLE_NAME = 'actors'",
                [$table],
            );

            if (! $fk) {
                continue;
            }

            DB::table($table)->update(['buyer_id' => null]);

            Schema::table($table, function (Blueprint $t) use ($fk) {
                $t->dropForeign($fk->name);
                $t->foreign('buyer_id')->references('id')->on('entity_contacts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('entity_contacts', function (Blueprint $table) {
            $table->dropColumn('is_buyer');
        });
    }
};
