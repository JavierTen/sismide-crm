<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Presupuesto por tipo de emprendimiento: cada año se configura cuánto tiene
 * cada emprendimiento individual y cada asociativo. Reemplaza el presupuesto
 * escrito a mano por emprendedor (purchase_budgets, que no tiene registros).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_programs', function (Blueprint $table) {
            $table->decimal('individual_budget', 15, 2)->default(0)->after('total_budget');
            $table->decimal('associative_budget', 15, 2)->default(0)->after('individual_budget');
        });

        DB::table('purchase_programs')->where('year', 2026)->update([
            'individual_budget'  => 10000000,
            'associative_budget' => 20000000,
        ]);

        Schema::dropIfExists('purchase_budgets');
    }

    public function down(): void
    {
        Schema::create('purchase_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrepreneur_id')->constrained('entrepreneurs')->cascadeOnDelete();
            $table->unsignedTinyInteger('block')->default(1);
            $table->decimal('authorized_amount', 15, 2);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['entrepreneur_id', 'block']);
        });

        Schema::table('purchase_programs', function (Blueprint $table) {
            $table->dropColumn(['individual_budget', 'associative_budget']);
        });
    }
};
