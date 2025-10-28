<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $roles = Role::all();
        return view('admin.sistema.user.roles',compact('roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //var_export($request->all());        die();
        $role = Role::create(['name' => $request->name]);
        return back();
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    { 
        $role = Role::find($id);
        $permisos = Permission::all();
        return view('admin.sistema.user.rolePermiso',compact('role','permisos'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $role = Role::find($id);
        $role->permissions()->sync($request->permisos);
        return redirect()->route("admin.user.rol.edit",$role)->withSuccess('Se asignaron los permisos correctamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }


    public function actualizar(Request $request, Role $role)
    {
        
        $role->permissions()->sync($request->permisos);
        return redirect()->route("roles.edit",$role)->withSuccess('Se asignaron los permisos correctamente');
    }
}
