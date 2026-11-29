<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Permisos del Módulo de Compras y de la habilitación en el Consolidado.
 * Se asignan al rol Admin; los demás roles se configuran desde la administración.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        // Matriz de adquisición
        'listPurchaseMatrix', 'createPurchaseItem', 'editPurchaseItem', 'deletePurchaseItem',
        'writePurchaseObservation',
        // Control General
        'listPurchaseControl', 'editPurchaseControl',
        // Casos
        'listPurchaseCases', 'createPurchaseCase', 'editPurchaseCase', 'deletePurchaseCase',
        // Proveedores
        'listSuppliers', 'createSupplier', 'editSupplier', 'deleteSupplier',
        // Catálogos y total del programa
        'managePurchaseSettings',
        // Consolidado de Evaluaciones
        'enablePurchases',
    ];

    public function up(): void
    {
        $admin = Role::where('name', 'Admin')->where('guard_name', 'web')->first();

        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            $admin?->givePermissionTo($permission);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        foreach (self::PERMISSIONS as $name) {
            $permission = Permission::where('name', $name)->where('guard_name', 'web')->first();

            if ($permission) {
                $permission->roles()->detach();
                $permission->delete();
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
