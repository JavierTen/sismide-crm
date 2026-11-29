<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Observaciones del gestor como hilo: cada observación es una fila (solo se
 * agregan). El ítem sigue guardando la última en manager_notes, que es la que
 * ven el Control General y el Excel. Las observaciones actuales pasan al hilo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_item_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->constrained('purchase_items')->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['purchase_item_id', 'created_at']);
        });

        DB::table('purchase_items')->whereNotNull('manager_notes')->where('manager_notes', '!=', '')->orderBy('id')
            ->each(fn ($item) => DB::table('purchase_item_observations')->insert([
                'purchase_item_id' => $item->id,
                'body'             => $item->manager_notes,
                'user_id'          => $item->manager_notes_by_id,
                'created_at'       => $item->manager_notes_at ?? $item->updated_at ?? now(),
            ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_item_observations');
    }
};
