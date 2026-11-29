<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Observación del gestor en cualquier emprendedor. Con writePurchaseObservation
 * solo se escribe en los emprendedores de los que se es gestor; este permiso
 * deja escribir en todos. Se asigna al rol Admin; a otros perfiles, desde Roles.
 */
return new class extends Migration
{
    private const PERMISSION = 'writeAnyPurchaseObservation';

    public function up(): void
    {
        $permission = Permission::firstOrCreate(['name' => self::PERMISSION, 'guard_name' => 'web']);

        Role::where('name', 'Admin')->where('guard_name', 'web')->first()?->givePermissionTo($permission);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permission = Permission::where('name', self::PERMISSION)->where('guard_name', 'web')->first();

        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
