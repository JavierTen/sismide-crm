<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Habilitación para compras: desde el Consolidado de Evaluaciones se marca
 * qué emprendedores pasan. Solo ellos aparecen en el Módulo de Compras.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_plans', function (Blueprint $table) {
            $table->timestamp('purchase_enabled_at')->nullable()->after('is_prioritized');
            $table->foreignId('purchase_enabled_by_id')->nullable()->after('purchase_enabled_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('business_plans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('purchase_enabled_by_id');
            $table->dropColumn('purchase_enabled_at');
        });
    }
};
