<?php 
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrupoCliente;
use App\Http\Requests\StoreGrupoClienteRequest;

class GrupoClienteController extends Controller
{
    public function index()
    {
        return GrupoCliente::withCount('clientes')
            ->orderBy('nombre')
            ->paginate(10);
    }
    
    public function store(StoreGrupoClienteRequest $request)
    {
        $grupo = GrupoCliente::create($request->validated());
        return response()->json($grupo, 201);
    }
    
    public function show($id)
    {
        return GrupoCliente::with('clientes')->findOrFail($id);
    }
}