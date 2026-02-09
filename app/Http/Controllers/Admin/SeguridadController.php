<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Yajra\DataTables\DataTables;

class SeguridadController extends Controller
{
    public function index()
    {
        $stats = [
            'usuarios' => User::count(),
            'activos' => User::whereNotNull('email_verified_at')->count(),
            'roles' => Role::count(),
            'permisos' => Permission::count()
        ];
        
        return view('admin.seguridad.index', compact('stats'));
    }

    public function usuarios()
    {
        return view('admin.seguridad.usuarios');
    }

    public function usuariosList()
    {
        $usuarios = User::with('roles')->select(['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at']);
        
        return DataTables::of($usuarios)
            ->addColumn('estado', function ($user) {
                return $user->email_verified_at 
                    ? '<span class="badge badge-success">Activo</span>'
                    : '<span class="badge badge-danger">Inactivo</span>';
            })
            ->addColumn('roles', function ($user) {
                return $user->roles->pluck('name')->implode(', ');
            })
            ->addColumn('ultimo_acceso', function ($user) {
                return $user->updated_at ? $user->updated_at->format('d/m/Y H:i') : 'Nunca';
            })
            ->addColumn('acciones', function ($user) {
                return '
                    <button class="btn btn-sm btn-primary" onclick="editarUsuario('.$user->id.')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-'.($user->email_verified_at ? 'warning' : 'success').'" onclick="toggleUsuario('.$user->id.')">
                        <i class="fas fa-'.($user->email_verified_at ? 'ban' : 'check').'"></i>
                    </button>';
            })
            ->rawColumns(['estado', 'acciones'])
            ->make(true);
    }

    public function storeUsuario(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $request->id,
            'password' => $request->id ? 'nullable|min:6' : 'required|min:6',
            'roles' => 'array'
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'email_verified_at' => $request->has('activo') ? now() : null
        ];

        if ($request->password) {
            $data['password'] = Hash::make($request->password);
        }

        $usuario = $request->id ? User::findOrFail($request->id) : new User();
        $usuario->fill($data);
        $usuario->save();

        if ($request->roles) {
            $roles = Role::whereIn('id', $request->roles)->pluck('name')->toArray();
            $usuario->syncRoles($roles);
        } else {
            $usuario->syncRoles([]);
        }

        return response()->json(['success' => true, 'message' => 'Usuario guardado correctamente']);
    }

    public function getUsuario($id)
    {
        $usuario = User::with('roles')->findOrFail($id);
        return response()->json([
            'id' => $usuario->id,
            'name' => $usuario->name,
            'email' => $usuario->email,
            'activo' => $usuario->email_verified_at ? true : false,
            'roles' => $usuario->roles->pluck('id')->toArray()
        ]);
    }

    public function toggleUsuario($id)
    {
        $usuario = User::findOrFail($id);
        $usuario->email_verified_at = $usuario->email_verified_at ? null : now();
        $usuario->save();

        return response()->json([
            'success' => true, 
            'message' => 'Estado del usuario actualizado',
            'estado' => $usuario->email_verified_at ? true : false
        ]);
    }

    public function roles()
    {
        return view('admin.seguridad.roles');
    }

    public function rolesList()
    {
        $roles = Role::withCount('users', 'permissions');
        
        return DataTables::of($roles)
            ->addColumn('usuarios_count', function ($role) {
                return '<span class="badge badge-info">'.$role->users_count.'</span>';
            })
            ->addColumn('permisos_count', function ($role) {
                return '<span class="badge badge-secondary">'.$role->permissions_count.'</span>';
            })
            ->addColumn('acciones', function ($role) {
                return '
                    <button class="btn btn-sm btn-primary" onclick="editarRol('.$role->id.')">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button class="btn btn-sm btn-info" onclick="asignarPermisos('.$role->id.')">
                        <i class="fas fa-key"></i>
                    </button>';
            })
            ->rawColumns(['usuarios_count', 'permisos_count', 'acciones'])
            ->make(true);
    }

    public function storeRol(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:roles,name,' . $request->id
        ]);

        $rol = $request->id ? Role::findOrFail($request->id) : new Role();
        $rol->name = $request->name;
        $rol->guard_name = 'web';
        $rol->save();

        return response()->json(['success' => true, 'message' => 'Rol guardado correctamente']);
    }

    public function permisos()
    {
        return view('admin.seguridad.permisos');
    }

    public function permisosList()
    {
        $permisos = Permission::withCount('roles');
        
        return DataTables::of($permisos)
            ->addColumn('roles_count', function ($permiso) {
                return '<span class="badge badge-info">'.$permiso->roles_count.'</span>';
            })
            ->addColumn('acciones', function ($permiso) {
                return '
                    <button class="btn btn-sm btn-primary" onclick="editarPermiso('.$permiso->id.')">
                        <i class="fas fa-edit"></i>
                    </button>';
            })
            ->rawColumns(['roles_count', 'acciones'])
            ->make(true);
    }

    public function storePermiso(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:permissions,name,' . $request->id
        ]);

        $permiso = $request->id ? Permission::findOrFail($request->id) : new Permission();
        $permiso->name = $request->name;
        $permiso->guard_name = 'web';
        $permiso->save();

        return response()->json(['success' => true, 'message' => 'Permiso guardado correctamente']);
    }

    public function getAllRoles()
    {
        $roles = Role::all(['id', 'name']);
        return response()->json($roles);
    }

    public function getRol($id)
    {
        $rol = Role::findOrFail($id);
        return response()->json($rol);
    }
    
    public function crearPermisosPos()
    {
        $permisos = [
            'editar-precios-pos' => 'Editar precios en POS',
            'gestionar-productos' => 'Gestionar productos',
            'buscar-productos' => 'Buscar productos en POS',
            'usar-pos' => 'Usar sistema POS',
            'ver-productos' => 'Ver listado de productos'
        ];
        
        foreach ($permisos as $nombre => $descripcion) {
            Permission::firstOrCreate(
                ['name' => $nombre, 'guard_name' => 'web'],
                ['description' => $descripcion]
            );
        }
        
        // Crear rol Vendedor si no existe
        $rolVendedor = Role::firstOrCreate(
            ['name' => 'Vendedor', 'guard_name' => 'web']
        );
        
        // Asignar permisos básicos al rol Vendedor
        $permisosVendedor = ['usar-pos', 'buscar-productos', 'ver-productos'];
        $rolVendedor->syncPermissions($permisosVendedor);
        
        return response()->json([
            'success' => true, 
            'message' => 'Permisos y rol Vendedor creados correctamente',
            'permisos_creados' => count($permisos),
            'rol_vendedor' => $rolVendedor->name
        ]);
    }

    public function crearPermisosEntidades()
    {
        $permisos = [
            'ver-entidades' => 'Ver listado de entidades comerciales',
            'crear-entidad' => 'Crear entidades comerciales (clientes/proveedores)',
            'editar-entidad' => 'Editar entidades comerciales',
            'eliminar-entidad' => 'Eliminar entidades comerciales',
            'consultar-sunat' => 'Consultar datos de SUNAT/RENIEC'
        ];
        
        foreach ($permisos as $nombre => $descripcion) {
            Permission::firstOrCreate(
                ['name' => $nombre, 'guard_name' => 'web'],
                ['description' => $descripcion]
            );
        }
        
        return response()->json([
            'success' => true, 
            'message' => 'Permisos de entidades comerciales creados correctamente',
            'permisos_creados' => count($permisos),
            'permisos' => array_keys($permisos)
        ]);
    }

    public function asignarPermisos(Request $request, $rolId)
    {
        if ($request->isMethod('get')) {
            $rol = Role::with('permissions')->findOrFail($rolId);
            $permisos = Permission::all();
            
            return response()->json([
                'rol' => $rol,
                'permisos' => $permisos,
                'asignados' => $rol->permissions->pluck('id')->toArray()
            ]);
        }

        $rol = Role::findOrFail($rolId);
        
        if ($request->permisos) {
            $permisos = Permission::whereIn('id', $request->permisos)->pluck('name')->toArray();
            $rol->syncPermissions($permisos);
        } else {
            $rol->syncPermissions([]);
        }

        return response()->json(['success' => true, 'message' => 'Permisos asignados correctamente']);
    }
}