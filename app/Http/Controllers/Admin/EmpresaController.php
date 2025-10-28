<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Empresa;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class EmpresaController extends Controller
{
    public function index(): View
    {
        $empresa = Empresa::first();  // Obtienes el primer registro como objeto
        return view('admin.configuracion.index_empresa', compact('empresa'));
    }


    public function store_image(Request $request): JsonResponse
    {
        $image = $request->file('file');
        $imageName = time() . '.' . $image->extension();
        $image->move(public_path('images'), $imageName);
        return response()->json(['success' => $imageName]);
    }
    // Método para actualizar una empresa
    public function update(Request $request, $id)
    {
        // Validar los datos que llegan desde el formulario
        $request->validate([
            'empresa' => 'required|string|max:180',
            'nombre_comercial' => 'required|string|max:250',
            'descripcion1' => 'nullable|string|max:200',
            'ruc' => 'required|string|max:20',
            'domicilio_fiscal' => 'nullable|string|max:200',
            'telefono_fijo' => 'nullable|string|max:30',
            'telefono_fijo2' => 'nullable|string|max:30',
            'telefono_movil' => 'nullable|string|max:30',
            'telefono_movil2' => 'nullable|string|max:30',
            'foto' => 'nullable|string|max:250',
            'correo' => 'nullable|string|max:150',
            'ubigeo' => 'nullable|string|max:6',
            'departamento' => 'nullable|string|max:50',
            'provincia' => 'nullable|string|max:50',
            'distrito' => 'nullable|string|max:50',
            'urbanizacion' => 'nullable|string|max:50',
            'codlocal' => 'nullable|string|max:50',
            'certificate' => 'nullable|string|max:50',
            'user_sunat' => 'nullable|string|max:50',
            'pwd_sunat' => 'nullable|string|max:15',
            'service' => 'required|in:FE_PRODUCCION,FE_BETA',
            'activo' => 'nullable|string|max:40',
        ]);
        // Encontrar la empresa por ID y actualizar los campos
        $empresa = Empresa::findOrFail($id);
        $empresa->update($request->all());

        // Redireccionar o devolver una respuesta
        return redirect()->route('empresa.index')->with('success', 'Empresa actualizada exitosamente.');
    }
}
