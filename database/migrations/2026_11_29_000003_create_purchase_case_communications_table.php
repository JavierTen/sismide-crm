<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Comunicaciones / Comentarios / Observaciones del caso como historial: cada
 * comunicación es una fila con autor y fecha (solo se agregan). Lo que ya
 * estaba escrito en el caso pasa al historial y la columna anterior se quita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_case_communications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_case_id')->constrained('purchase_cases')->cascadeOnDelete();
            $table->text('body');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['purchase_case_id', 'created_at']);
        });

        DB::table('purchase_cases')->whereNotNull('communications')->where('communications', '!=', '')->orderBy('id')
            ->each(fn ($case) => DB::table('purchase_case_communications')->insert([
                'purchase_case_id' => $case->id,
                'body'             => $case->communications,
                'user_id'          => $case->updated_by_id,
                'created_at'       => $case->updated_at ?? $case->created_at ?? now(),
            ]));

        Schema::table('purchase_cases', fn (Blueprint $table) => $table->dropColumn('communications'));
    }

    public function down(): void
    {
        Schema::table('purchase_cases', fn (Blueprint $table) => $table->text('communications')->nullable()->after('solution'));

        DB::table('purchase_case_communications')->orderBy('created_at')->get()->groupBy('purchase_case_id')
            ->each(fn ($rows, $caseId) => DB::table('purchase_cases')->where('id', $caseId)
                ->update(['communications' => $rows->pluck('body')->implode("\n")]));

        Schema::dropIfExists('purchase_case_communications');
    }
};
