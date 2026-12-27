<?php

namespace Tests;

use App\Models\Comprobante;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Los tests de colas/SIRE no necesitan los asientos contables que dispara
        // ComprobanteObserver al crear comprobantes (requieren catálogos contables).
        Comprobante::flushEventListeners();
    }

    /**
     * Crea un usuario con rol admin para probar rutas protegidas por role:admin.
     */
    protected function usuarioAdmin(): User
    {
        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
