<?php
namespace App\Policies;

use App\Models\User;
use App\Models\GrupoCliente;

class GrupoClientePolicy
{
    public function viewAny(User $user)
    {
        return $user->can('clientes.manage');
    }
    
    public function create(User $user)
    {
        return $user->hasRole('admin');
    }
}