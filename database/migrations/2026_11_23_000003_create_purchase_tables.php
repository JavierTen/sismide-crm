<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de Compras: matriz de adquisición, seguimiento de cada ítem, casos,
 * proveedores, órdenes de compra, catálogos y total del programa por año.
 *
 * Las reglas de unicidad del documento (SOLPED, N° de caso, proveedor, O.C de
 * un solo proveedor) quedan también en la base de datos. SOLPED y N° de caso
 * usan una columna generada que solo cuenta los registros no eliminados, para
 * que un ítem o caso eliminado no bloquee su número.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Total del programa por año (configurable, sin tocar código).
        Schema::create('purchase_programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->unique();
            $table->string('name', 120);
            $table->decimal('total_budget', 15, 2);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Catálogos configurables. `code` identifica los valores que usa la
        // lógica del módulo (no se pueden eliminar); el nombre sí se puede editar.
        Schema::create('purchase_catalogs', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['item_status', 'delivery_status', 'unit', 'collection_center']);
            $table->string('code', 40)->nullable();
            $table->string('name', 120);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['type', 'name']);
            $table->unique(['type', 'code']);
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 190)->unique(); // la intercalación no distingue mayúsculas
            $table->string('contact')->nullable();
            $table->string('location')->nullable();
            $table->string('region')->nullable();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Presupuesto autorizado por emprendedor (y por bloque, si se llegan a usar).
        Schema::create('purchase_budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrepreneur_id')->constrained('entrepreneurs')->cascadeOnDelete();
            $table->unsignedTinyInteger('block')->default(1);
            $table->decimal('authorized_amount', 15, 2);
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['entrepreneur_id', 'block']);
        });

        // Una O.C pertenece a un solo proveedor y puede cubrir varios ítems.
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 60)->unique();
            $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entrepreneur_id')->constrained('entrepreneurs')->cascadeOnDelete();
            $table->unsignedTinyInteger('block')->default(1);

            // Datos del ítem (Matriz de adquisición)
            $table->text('specification');
            $table->foreignId('unit_id')->constrained('purchase_catalogs');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->decimal('transport_cost', 15, 2)->default(0);

            // Valor original: se guarda al crear y no cambia nunca (RN-04).
            $table->text('original_specification');
            $table->unsignedInteger('original_quantity');
            $table->decimal('original_unit_price', 15, 2);
            $table->decimal('original_transport_cost', 15, 2)->default(0);

            // Seguimiento (Control General)
            $table->foreignId('status_id')->constrained('purchase_catalogs');
            $table->foreignId('delivery_status_id')->nullable()->constrained('purchase_catalogs');
            // Comprador / auxiliar de abastecimiento: un actor (contacto) del módulo Entidades.
            $table->foreignId('buyer_id')->nullable()->constrained('entity_contacts')->nullOnDelete();
            $table->string('solped', 60)->nullable();
            $table->string('solped_active', 60)->nullable()->storedAs('IF(deleted_at IS NULL, solped, NULL)');
            $table->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $table->string('migo', 60)->nullable();
            $table->decimal('po_amount', 15, 2)->nullable(); // valor de este ítem en la O.C, con IVA
            $table->date('po_sent_at')->nullable();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->restrictOnDelete();
            $table->string('delivery_address')->nullable();
            $table->string('location')->nullable();
            $table->date('negotiated_delivery_date')->nullable();
            $table->text('supply_notes')->nullable();
            $table->text('purchasing_notes')->nullable();

            // Observación del gestor (botón de la Matriz)
            $table->text('manager_notes')->nullable();
            $table->foreignId('manager_notes_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('manager_notes_at')->nullable();

            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('solped_active');
            $table->index(['entrepreneur_id', 'block']);
        });

        Schema::create('purchase_cases', function (Blueprint $table) {
            $table->id();
            $table->string('number', 40);
            $table->string('number_active', 40)->nullable()->storedAs('IF(deleted_at IS NULL, number, NULL)');
            $table->foreignId('purchase_item_id')->constrained('purchase_items')->cascadeOnDelete();
            $table->foreignId('buyer_id')->nullable()->constrained('entity_contacts')->nullOnDelete();
            $table->text('request')->nullable();
            $table->text('solution')->nullable();
            $table->text('communications')->nullable();
            $table->text('budget_note')->nullable();
            $table->date('opened_at');
            $table->date('closed_at')->nullable();
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('number_active');
        });

        // Historial del ítem: solo se agregan filas; nunca se editan ni se borran.
        Schema::create('purchase_item_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->constrained('purchase_items')->cascadeOnDelete();
            $table->string('case_number', 40)->nullable();
            $table->text('description');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['purchase_item_id', 'created_at']);
        });

        $this->seedCatalogs();
    }

    private function seedCatalogs(): void
    {
        $now = now();
        $rows = [];

        $coded = [
            'item_status' => [
                'pending'         => 'PENDIENTE',
                'quoting'         => 'EN COTIZACIÓN',
                'quote_approved'  => 'COTIZACIÓN APROBADA',
                'pending_solped'  => 'PENDIENTE SOLP',
                'pending_po'      => 'PENDIENTE O.C',
                'purchased'       => 'COMPRADO',
                'not_purchased'   => 'NO SE COMPRA',
                'budget_complete' => 'PRESP COMPLETO',
            ],
            'delivery_status' => [
                'pending_delivery' => 'PEND POR ENTREGA',
                'in_warehouse'     => 'EN BODEGA',
                'delivered'        => 'ENTREGADO EN MUNICIPIO',
                'not_purchased'    => 'NO SE COMPRA',
            ],
        ];

        foreach ($coded as $type => $values) {
            $sort = 1;
            foreach ($values as $code => $name) {
                $rows[] = ['type' => $type, 'code' => $code, 'name' => $name, 'sort' => $sort++, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        $plain = [
            'unit' => ['Unidad', 'Par', 'Juego', 'Kit', 'Docena', 'Caja', 'Paquete', 'Bulto', 'Rollo', 'Metro', 'Metro cuadrado', 'Kilo', 'Gramo', 'Litro', 'Galón', 'Servicio'],
            'collection_center' => ['Universidad Areandina'],
        ];

        foreach ($plain as $type => $values) {
            foreach ($values as $i => $name) {
                $rows[] = ['type' => $type, 'code' => null, 'name' => $name, 'sort' => $i + 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }
        }

        DB::table('purchase_catalogs')->insert($rows);

        DB::table('purchase_programs')->insert([
            'year' => 2026, 'name' => 'Cohorte VI', 'total_budget' => 250000000,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_item_histories');
        Schema::dropIfExists('purchase_cases');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('purchase_budgets');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('purchase_catalogs');
        Schema::dropIfExists('purchase_programs');
    }
};
