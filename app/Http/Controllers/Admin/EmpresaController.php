<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Empresa;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class EmpresaController extends Controller
{
    /**
     * Listar todas las empresas/sedes
     */
    public function index(): View
    {
        $empresas = Empresa::all();
        return view('admin.configuracion.empresas.index', compact('empresas'));
    }

    /**
     * Formulario de creación
     */
    public function create(): View
    {
        return view('admin.configuracion.empresas.create');
    }

    /**
     * Guardar nueva empresa
     */
    public function store(Request $request)
    {
        $data = $this->validateRequest($request);
        Empresa::create($data);

        return redirect()->route('admin.empresa.index')->with('success', 'Nueva sede registrada exitosamente.');
    }

    /**
     * Formulario de edición
     */
    public function edit($id): View
    {
        $empresa = Empresa::findOrFail($id);
        return view('admin.configuracion.empresas.edit', compact('empresa'));
    }

    /**
     * Actualizar empresa existente
     */
    public function update(Request $request, $id)
    {
        $data = $this->validateRequest($request, $id);
        $empresa = Empresa::findOrFail($id);
        $empresa->update($data);

        return redirect()->route('admin.empresa.index')->with('success', 'Sede actualizada exitosamente.');
    }

    /**
     * Eliminar empresa
     */
    public function destroy($id)
    {
        $empresa = Empresa::findOrFail($id);
        
        // Verificar si tiene movimientos antes de borrar (opcional, mejor desactivar)
        $empresa->delete();

        return redirect()->route('admin.empresa.index')->with('success', 'Sede eliminada correctamente.');
    }

    /**
     * Helper para subir logo
     */
    public function store_image(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $image = $request->file('file');
        $imageName = time().'_'.\Illuminate\Support\Str::random(8).'.'.$image->extension();
        $image->move(public_path('images'), $imageName);

        return response()->json(['success' => $imageName]);
    }

    /**
     * Reglas de validación centralizadas
     */
    protected function validateRequest(Request $request, $id = null)
    {
        return $request->validate([
            'empresa' => 'required|string|max:180',
            'nombre_comercial' => 'required|string|max:250',
            'ruc' => 'required|string|max:20',
            'domicilio_fiscal' => 'nullable|string|max:200',
            'departamento' => 'nullable|string|max:50',
            'provincia' => 'nullable|string|max:50',
            'distrito' => 'nullable|string|max:50',
            'urbanizacion' => 'nullable|string|max:50',
            'codlocal' => 'nullable|string|max:50',
            'telefono_fijo' => 'nullable|string|max:30',
            'telefono_movil' => 'nullable|string|max:30',
            'correo' => 'nullable|email|max:150',
            'foto' => 'nullable|string|max:250',
            'user_sunat' => 'nullable|string|max:50',
            'pwd_sunat' => 'nullable|string|max:50',
            'certificate' => 'nullable|string|max:50',
            'service' => 'required|in:FE_PRODUCCION,FE_BETA',
            'igv_porcentaje' => 'nullable|numeric|min:0|max:100',
            'transporte_placa' => 'nullable|string|max:20',
            'transporte_chofer_tipo_doc' => 'nullable|string|max:5',
            'transporte_chofer_doc' => 'nullable|string|max:20',
            'transporte_chofer_nombres' => 'nullable|string|max:100',
            'transporte_chofer_apellidos' => 'nullable|string|max:100',
            'transporte_chofer_licencia' => 'nullable|string|max:30',
            'activo' => 'nullable|string|max:40',
            'sunat_client_id' => 'nullable|string|max:250',
            'sunat_client_secret' => 'nullable|string|max:250',
            'sunat_gre_client_id' => 'nullable|string|max:250',
            'sunat_gre_client_secret' => 'nullable|string|max:250',
            'factiliza_api_url' => 'nullable|string|max:250',
            'factiliza_bearer_token' => 'nullable|string',
            'factiliza_usuario' => 'nullable|string|max:50',
            'factiliza_password' => 'nullable|string|max:50',
            'pos_autorizacion_precio' => 'nullable|boolean',
        ]);
    }
}
