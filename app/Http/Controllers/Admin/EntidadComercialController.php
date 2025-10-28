<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EntidadComercial;
use App\Models\TipoCliente;
use App\Models\GrupoCliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log; // Asegúrate de usar Log si es necesario
use Yajra\DataTables\Datatables;
// No necesitas Peru\Jne\DniFactory ni Peru\Sunat\RucFactory si usas Factiliza para ambos

class EntidadComercialController extends Controller
{
    public function index(Request $request)
    {
        // Obtener el tipo de la URL, por defecto 'clientes'
        $filtro_tipo = $request->input('tipo', 'clientes');
        if (!in_array($filtro_tipo, ['clientes', 'proveedores', 'ambos', 'todos'])) {
            $filtro_tipo = 'clientes'; // Fallback a un valor seguro
        }


        $data = [
            'tipo_clientes' => TipoCliente::all(), // Para el dropdown en el modal
            'grupos_clientes' => GrupoCliente::where('activo', true)->get(), // Para el dropdown en el modal
            'filtro_tipo' => $filtro_tipo
        ];
        
        // Cambia la ruta de la vista si la has movido o renombrado
        return view('admin.entidades.index', $data);
    }
    
    public function list(Request $request)
    {
        $query = EntidadComercial::with(['tipoCliente', 'grupo'])
                    ->select('entidades_comerciales.*'); // Seleccionar explícitamente para evitar ambigüedades

        // Aplicar filtro basado en el parámetro 'tipo'
        $tipoFiltro = $request->input('tipo', 'clientes');

        if ($tipoFiltro === 'clientes') {
            $query->where('es_cliente', true);
        } elseif ($tipoFiltro === 'proveedores') {
            $query->where('es_proveedor', true);
        } elseif ($tipoFiltro === 'ambos') {
            $query->where('es_cliente', true)->where('es_proveedor', true);
        }
        // Si tipoFiltro es 'todos' o no se especifica uno de los anteriores, no se aplica filtro de tipo aquí
        // (o podrías tener una lógica para 'todos' si es diferente a no filtrar)


        // Filtros adicionales que tenías (ej. por grupo_id, tipo_cliente_id)
        if ($request->has('grupo_id') && $request->grupo_id) {
            $query->where('grupo_cliente_id', $request->grupo_id);
        }
        if ($request->has('tipo_cliente_id') && $request->tipo_cliente_id) {
            $query->where('tipo_cliente_id', $request->tipo_cliente_id);
        }
    
        return DataTables::of($query)
                ->addColumn('action', function ($row) {
                    // Los botones se renderizan en el JS de DataTables para más flexibilidad
                    return ''; 
                })
                ->rawColumns(['action']) // Si usaras HTML en alguna columna desde aquí
                ->make(true);
    }

    // Método para obtener datos de una entidad para el modal de edición
    public function getEntidadData($id)
    {
        $entidad = EntidadComercial::find($id);
        if ($entidad) {
            return response()->json(['success' => true, 'data' => $entidad]);
        }
        return response()->json(['success' => false, 'message' => 'Entidad no encontrada.'], 404);
    }


    public function store(Request $request)
    {
        $validatedData = $this->validateData($request);
        
        $data = $request->all(); // Obtener todos los datos del request

        // Asegurar que los booleanos se manejen correctamente
        // Los checkboxes no marcados no se envían, así que se usa input() con valor por defecto
        $data['es_cliente'] = $request->input('es_cliente', 0);
        $data['es_proveedor'] = $request->input('es_proveedor', 0);

        // Determinar tipo_entidad
        $data['tipo_entidad'] = $this->determinarTipoEntidad($data);
        
        // Añadir usuario_creacion_id o usuario_actualizacion_id si los usas
        // if (!$request->entidad_id) { // Si es nueva entidad
        //    $data['usuario_creacion_id'] = auth()->id(); 
        // } else { // Si es actualización
        //    $data['usuario_actualizacion_id'] = auth()->id();
        // }


        try {
            $entidad = EntidadComercial::updateOrCreate(
                ['id' => $request->entidad_id], // entidad_id viene del input hidden del modal
                $validatedData // Usar solo los datos validados y procesados
            );

            return response()->json([
                'success' => true, // Cambiado a booleano para consistencia
                'message' => 'Entidad guardada correctamente.', // Mensaje más descriptivo
                'id' => $entidad->id,
                'text' => strtoupper(trim($entidad->razon_social)), // Para select2 si lo usas después
                'data' => [
                    'ruc' => $entidad->ruc,
                    'direccion' => $entidad->direccion,
                    'telefono' => $entidad->telefono
                ]
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'message' => 'Error de validación.', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('Error al guardar entidad: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Ocurrió un error inesperado al guardar la entidad.'], 500);
        }
    }

    private function validateData(Request $request)
    {
        $entidadId = $request->input('entidad_id'); // Para la regla unique
        $tipoClienteId = $request->input('tipo_cliente_id');

        $rules = [
            'razon_social' => 'required|string|max:255',
            'nombre_comercial' => 'nullable|string|max:255',
            'direccion' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'pagina_web' => 'nullable|url|max:255',
            'tipo_cliente_id' => 'required|exists:tipo_clientes,id',
            'grupo_cliente_id' => 'nullable|exists:grupos_clientes,id',
            // 'empleado_id_responsable' => 'nullable|exists:empleados,id', // Si lo usas en el modal
            'es_cliente' => 'required_without:es_proveedor|boolean',
            'es_proveedor' => 'required_without:es_cliente|boolean',
        ];

        // Validación de RUC/DNI según tipo_cliente_id
        if ($tipoClienteId == '1') { // Persona Natural (DNI)
            // Para DNI, único en la tabla, ignorando el registro actual si se está editando
            $rules['ruc'] = 'required|digits:8|unique:entidades_comerciales,ruc,' . $entidadId . ',id,tipo_cliente_id,1';
        } elseif ($tipoClienteId == '2') { // Persona Jurídica (RUC)
            // Para RUC, único en la tabla, ignorando el registro actual si se está editando
            $rules['ruc'] = 'required|digits:11|unique:entidades_comerciales,ruc,' . $entidadId . ',id,tipo_cliente_id,2';
        } else { // Otro (tipo_cliente_id '0' u otros que puedas tener)
            // Para "Otros", el RUC/DNI puede ser más flexible, pero aún así único si es un identificador.
            // Ajusta max:20 si es necesario.
            $rules['ruc'] = 'required|string|max:20|unique:entidades_comerciales,ruc,' . $entidadId . ',id,tipo_cliente_id,' . $tipoClienteId;
        }
        
        $messages = [
            'ruc.unique' => 'El RUC/DNI ingresado ya se encuentra registrado para este tipo de persona.',
            'ruc.digits' => 'El RUC/DNI debe tener la cantidad de dígitos correcta para el tipo de persona seleccionado.',
            'es_cliente.required_without' => 'La entidad debe ser marcada como Cliente o Proveedor (o ambos).',
            'es_proveedor.required_without' => 'La entidad debe ser marcada como Cliente o Proveedor (o ambos).',
        ];

        return $request->validate($rules, $messages);
    }


    private function determinarTipoEntidad(array $data)
    {
        // Los checkboxes envían '1' si están marcados, o no se envían si no lo están.
        // En el método store, ya nos aseguramos que $data['es_cliente'] y $data['es_proveedor'] sean 0 o 1.
        $esCliente = !empty($data['es_cliente']) && $data['es_cliente'] == '1';
        $esProveedor = !empty($data['es_proveedor']) && $data['es_proveedor'] == '1';

        if ($esCliente && $esProveedor) {
            return 'ambos';
        } elseif ($esCliente) {
            return 'cliente';
        } elseif ($esProveedor) {
            return 'proveedor';
        }
        // Este caso no debería ocurrir si la validación 'required_without' funciona bien.
        // Pero como fallback, o si permites entidades sin tipo:
        return null; 
    }

    public function getsunat(Request $request)
    {
        $rucConsultar = trim($request->ruc);
        if (empty($rucConsultar)) {
            return response()->json(['error' => true, 'message' => 'El RUC/DNI no puede estar vacío.'], 400);
        }

        // Verificar si la entidad ya existe en la base de datos localmente
        $entidadExistente = EntidadComercial::where('ruc', $rucConsultar)->first();

        if ($entidadExistente) {
            // Si ya existe, devolvemos sus datos y un indicador
            return response()->json([
                'status' => 200, // O un código personalizado para 'ya existe localmente'
                'message' => 'Entidad ya registrada en el sistema.',
                'data' => [ // Asegúrate que la estructura coincida con lo que espera el frontend
                    'ruc' => $entidadExistente->ruc,
                    'razon_social' => $entidadExistente->razon_social,
                    'nombre_comercial' => $entidadExistente->nombre_comercial,
                    'direccion' => $entidadExistente->direccion,
                    'telefono' => $entidadExistente->telefono,
                    'email' => $entidadExistente->email,
                    'tipo' => $entidadExistente->tipo_cliente_id, // ID del tipo de cliente
                    'id_entidad_local' => $entidadExistente->id, // ID de tu tabla
                    'es_cliente' => $entidadExistente->es_cliente,
                    'es_proveedor' => $entidadExistente->es_proveedor,
                    'estado' => 'existe_local' // Un estado para diferenciarlo de 'nuevo' de la API externa
                ]
            ]);
        }
        
        // Si no existe localmente, proceder a consultar el servicio externo
        // La lógica de decidir si es buscarRuc o buscarDni puede basarse en la longitud
        // o dejar que la API de Factiliza lo maneje si es capaz.
        // Aquí asumimos que tu método `buscarConFactiliza` maneja esto.
        return $this->buscarConFactiliza($rucConsultar);
    }

    private function buscarConFactiliza($numeroDocumento)
    {
        // Determinar URL basado en longitud (8 para DNI, 11 para RUC)
        // Esto es una suposición, Factiliza podría tener un endpoint único o diferente lógica.
        $tipoBusqueda = '';
        if (strlen($numeroDocumento) === 8) {
            $tipoBusqueda = 'dni';
            $url = "https://api.factiliza.com/pe/v1/dni/info/{$numeroDocumento}";
        } elseif (strlen($numeroDocumento) === 11) {
            $tipoBusqueda = 'ruc';
            $url = "https://api.factiliza.com/pe/v1/ruc/info/{$numeroDocumento}";
        } else {
            return response()->json(['error' => true, 'message' => 'Longitud de documento no válida para DNI/RUC.'], 400);
        }
        
        // Token de autorización (considera moverlo a config o .env)
        $token = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiI1NTgiLCJuYW1lIjoiUEVSVklMTEEiLCJlbWFpbCI6InBlcmV6dmlsbGFsdGFAZ21haWwuY29tIiwiaHR0cDovL3NjaGVtYXMubWljcm9zb2Z0LmNvbS93cy8yMDA4LzA2L2lkZW50aXR5L2NsYWltcy9yb2xlIjoiY29uc3VsdG9yIn0.tAPf6AgpLBrOBIaiuH8zxVtB4gNG05e52zHWPP0q40o';
        $headers = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json' // Es buena práctica indicar el tipo de contenido esperado
        ];

        $responseCurl = $this->hacerPeticionCurl($url, $headers);
        $dataApi = json_decode($responseCurl, true); // Decodificar como array asociativo

        if (isset($dataApi['status']) && $dataApi['status'] === 200 && isset($dataApi['data'])) {
            $apiData = $dataApi['data'];
            $responseData = [
                'status' => 200,
                'message' => 'Consulta exitosa.',
                'data' => [
                    'ruc' => $apiData['numero'] ?? $numeroDocumento,
                    'razon_social' => str_replace(",", "", $apiData['nombre_o_razon_social'] ?? $apiData['nombre_completo'] ?? ''),
                    'nombre_comercial' => $apiData['nombre_comercial'] ?? '', // Si la API lo devuelve
                    'direccion' => $apiData['direccion_completa'] ?? $apiData['direccion'] ?? '',
                    'telefono' => '', // Factiliza usualmente no devuelve teléfono
                    'email' => '',   // Ni email
                    // Determinar 'tipo' (tipo_cliente_id) basado en la búsqueda o respuesta de la API
                    'tipo' => ($tipoBusqueda === 'dni') ? '1' : (($tipoBusqueda === 'ruc') ? '2' : '0'),
                    'estado' => 'nuevo' // Indica que es nuevo para tu sistema, obtenido de API externa
                ]
            ];
            return response()->json($responseData);
        } elseif (isset($dataApi['message'])) {
            return response()->json(['error' => true, 'message' => $dataApi['message']], $dataApi['status'] ?? 404);
        }

        Log::warning("Respuesta inesperada de Factiliza para {$numeroDocumento}: " . $responseCurl);
        return response()->json(['error' => true, 'message' => 'No se pudo obtener información o el formato de respuesta es inesperado.'], 500);
    }


    private function hacerPeticionCurl($url, $headers)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '', // Permitir cualquier codificación
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 15, // Timeout de 15 segundos
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET', // O POST si la API lo requiere
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            Log::error("cURL Error #:" . $err . " para URL: " . $url);
            // Considera lanzar una excepción o devolver un error específico
            return json_encode(['error' => true, 'message' => 'Error de cURL: ' . $err]);
        }
        return $response;
    }

    // El método select2 que tenías, si aún lo necesitas para otras partes:
    public function select2(Request $request)
    {
        $term = $request->q;
        $query = EntidadComercial::select(
            'id', 
            'razon_social as text', 
            'ruc', 
            'direccion', // Cambiado de 'domicilio1'
            'telefono' // Cambiado de 'telefono_movil_1'
        )
        ->where(function ($q) use ($term) {
            $q->where("ruc", "LIKE", "%{$term}%")
              ->orWhere("razon_social", "LIKE", "%{$term}%");
        });
    
        // Filtrar por tipo de entidad (cliente/proveedor) si es necesario
        if ($request->filled('entity_type')) { // ej. 'cliente' o 'proveedor'
            if ($request->entity_type == 'cliente') {
                $query->where('es_cliente', true);
            } elseif ($request->entity_type == 'proveedor') {
                $query->where('es_proveedor', true);
            }
        }
        
        // Filtrar por tipo de persona (tipo_cliente_id)
        if ($request->filled('t')) {
            if ($request->t == 2) {
                $query->where('tipo_cliente_id', 2);
            } else {
                $query->where('tipo_cliente_id', '!=', 2);
            }
        }
    
        $data = $query->limit(10)->get();
    
        return response()->json([ // Formato estándar para Select2
            'results' => $data
        ]);
    }

    public function destroy($id){
        try {
            $entidad = EntidadComercial::findOrFail($id);
            $entidad->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Entidad eliminada correctamente.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la entidad: ' . $e->getMessage()
            ], 500);
        }
    }
}
