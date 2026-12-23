<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permiso = Permission::firstOrCreate([
            'name' => 'produccion.solicitar',
            'guard_name' => 'web',
        ]);

        foreach (['admin', 'vendedor'] as $roleName) {
            $rol = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($rol) {
                $rol->givePermissionTo($permiso);
            }
        }
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permiso = Permission::where('name', 'produccion.solicitar')->where('guard_name', 'web')->first();
        if ($permiso) {
            $permiso->delete();
        }
    }
};
