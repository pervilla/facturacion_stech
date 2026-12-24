<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $permiso = Permission::firstOrCreate([
            'name' => 'produccion.gestionar',
            'guard_name' => 'web',
        ]);

        $rol = Role::where('name', 'fabrica')->first();
        if ($rol && ! $rol->hasPermissionTo($permiso)) {
            $rol->givePermissionTo($permiso);
        }
    }

    public function down(): void
    {
        $rol = Role::where('name', 'fabrica')->first();
        if ($rol) {
            $rol->revokePermissionTo('produccion.gestionar');
        }
    }
};
