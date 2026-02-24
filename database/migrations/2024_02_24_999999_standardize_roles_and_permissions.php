<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // Limpiar caché de permisos
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Estandarización de ROLES
        $this->renameRole('Administrador', 'admin');
        $this->renameRole('Vendedor', 'vendedor');
        $this->renameRole('Fabrica', 'fabrica');

        // 2. Creación/Renombre de PERMISOS (modulo.accion)

        // Ventas / POS
        $this->safeRenamePermission('buscar-productos', 'pos.vender');
        $this->ensurePermission('ventas.listar');
        $this->ensurePermission('ventas.anular');

        // Entidades
        $this->safeRenamePermission('ver-entidades', 'entidades.ver');
        $this->safeRenamePermission('crear-entidad', 'entidades.crear');
        $this->safeRenamePermission('editar-entidad', 'entidades.editar');
        $this->safeRenamePermission('eliminar-entidad', 'entidades.eliminar');

        // Hospitality
        $this->safeRenamePermission('gestionar-hospitality', 'hospitality.gestionar');
        $this->ensurePermission('hospitality.ver');

        // E-commerce
        $this->safeRenamePermission('gestionar-ecommerce', 'ecommerce.gestionar');
        $this->ensurePermission('ecommerce.pedidos');

        // Logística
        $this->safeRenamePermission('gestionar-inventario', 'logistica.inventario');
        $this->safeRenamePermission('gestionar-productos', 'logistica.productos');
        $this->ensurePermission('logistica.almacenes');
        $this->ensurePermission('logistica.traslados');

        // Producción y Recetas
        $this->ensurePermission('produccion.gestionar');
        $this->ensurePermission('recetas.gestionar');

        // Finanzas
        $this->ensurePermission('finanzas.ver');
        $this->ensurePermission('caja.ver');

        // Sistema
        $this->safeRenamePermission('Crear Roles', 'sistema.roles');
        $this->safeRenamePermission('Crear Permisos', 'sistema.permisos');
        $this->safeRenamePermission('admin.user.rol', 'sistema.asignar_roles');
        $this->ensurePermission('sistema.configuracion');

        // 3. Asignación masiva
        $vendedor = Role::where('name', 'vendedor')->first();
        if ($vendedor) {
            $vendedor->syncPermissions([
                'pos.vender',
                'ventas.listar',
                'entidades.ver',
                'entidades.crear',
                'entidades.editar',
                'caja.ver',
            ]);
        }

        $admin = Role::where('name', 'admin')->first();
        if ($admin) {
            $admin->syncPermissions(Permission::all());
        }
    }

    private function renameRole(string $oldName, string $newName)
    {
        DB::table('roles')->where('name', $oldName)->update(['name' => $newName]);
    }

    private function safeRenamePermission(string $oldName, string $newName)
    {
        $perm = Permission::where('name', $oldName)->first();
        if ($perm) {
            $perm->update(['name' => $newName]);
        } else {
            $this->ensurePermission($newName);
        }
    }

    private function ensurePermission(string $name)
    {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
    }

    public function down(): void {}
};
