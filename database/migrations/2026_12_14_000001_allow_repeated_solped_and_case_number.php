<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La SOLPED y el N° de caso se pueden repetir (decisión del 2026-12-14): una
 * misma SOLPED puede cubrir varios ítems y un mismo caso varios ítems. Se quitan
 * los índices únicos y las columnas generadas que solo existían para ellos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropUnique('purchase_items_solped_active_unique');
        });
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn('solped_active');
            $table->index('solped');
        });

        Schema::table('purchase_cases', function (Blueprint $table) {
            $table->dropUnique('purchase_cases_number_active_unique');
        });
        Schema::table('purchase_cases', function (Blueprint $table) {
            $table->dropColumn('number_active');
            $table->index('number');
        });
    }

    /** Solo funciona si no hay SOLPED ni N° de caso repetidos entre registros no eliminados. */
    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropIndex(['solped']);
            $table->string('solped_active', 60)->nullable()->storedAs('IF(deleted_at IS NULL, solped, NULL)')->after('solped');
            $table->unique('solped_active');
        });

        Schema::table('purchase_cases', function (Blueprint $table) {
            $table->dropIndex(['number']);
            $table->string('number_active', 40)->nullable()->storedAs('IF(deleted_at IS NULL, number, NULL)')->after('number');
            $table->unique('number_active');
        });
    }
};
