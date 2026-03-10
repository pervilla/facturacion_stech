<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up()
    {
        // 1. Crear permisos de Compras
        $permisos = [
            'compras.ver' => 'Ver listado de movimientos y compras',
            'compras.crear' => 'Crear nuevos ingresos de mercadería (SUNAT/Guía)',
        ];

        foreach ($permisos as $name => $desc) {
            Permission::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['description' => $desc]
            );
        }

        // 2. Asignar a rol admin
        $admin = Role::where('name', 'admin')->first();
        if ($admin) {
            $admin->givePermissionTo(array_keys($permisos));
        }
    }

    public function down()
    {
        Permission::whereIn('name', ['compras.ver', 'compras.crear'])->delete();
    }
};
