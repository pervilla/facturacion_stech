<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorium;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Datatables;

class CategoriaController extends Controller
{
    public function index()
    {
        return view('admin.almacen.categorias.index');
    }

    public function list()
    {
        $categorias = Categorium::withCount([
            'productos as modelos_count' => function ($q) {
                $q->whereNull('prod_padre_id');
            },
        ])
            ->orderByDesc('cat_estado')
            ->orderBy('cat_orden')
            ->orderBy('cat_nombre')
            ->get();

        return DataTables::of($categorias)
            ->addColumn('acciones', function ($categoria) {
                return '<div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary btn-view" title="Ver">
                        <i class="fas fa-eye"></i>
                    </button>
                    <button type="button" class="btn btn-outline-primary btn-edit" title="Editar">
                        <i class="fas fa-edit"></i>
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-delete" title="Eliminar">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>';
            })
            ->rawColumns(['acciones'])
            ->toJson();
    }

    public function listSimple()
    {
        $categorias = Categorium::where('cat_estado', 1)
            ->select('cat_id', 'cat_nombre')
            ->orderBy('cat_orden')
            ->orderBy('cat_nombre')
            ->get();

        return response()->json($categorias);
    }

    public function store(Request $request)
    {
        $id = $request->filled('cat_id') ? (int) $request->cat_id : null;

        $validated = $request->validate([
            'cat_id' => 'nullable|integer|exists:categoria,cat_id',
            'descripcion' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categoria', 'cat_nombre')->ignore($id, 'cat_id'),
            ],
            'estado' => 'required|in:0,1',
            'funcion' => 'required|in:0,1',
            'mostrar_pos' => 'required|in:0,1',
            'orden' => 'nullable|integer|min:0|max:9999',
        ], [
            'descripcion.required' => 'El nombre de la categoría es requerido',
            'descripcion.unique' => 'Ya existe una categoría con ese nombre',
        ]);

        $nombre = trim(preg_replace('/\s+/', ' ', $validated['descripcion']));

        $categoria = Categorium::updateOrCreate(
            ['cat_id' => $id],
            [
                'cat_nombre' => $nombre,
                'cat_estado' => (int) $validated['estado'],
                'cat_funcion' => (int) $validated['funcion'],
                'cat_mostrar_pos' => (int) $validated['mostrar_pos'],
                'cat_orden' => (int) ($validated['orden'] ?? 0),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Categoría guardada correctamente',
            'categoria' => $categoria,
        ]);
    }

    public function destroy(Request $request)
    {
        $categoria = Categorium::find((int) $request->input('cat_id'));

        if (!$categoria) {
            return response()->json([
                'success' => false,
                'message' => 'Categoría no encontrada',
            ], 404);
        }

        $productosAsociados = Producto::where('prod_categoria_id', $categoria->cat_id)->count();

        if ($productosAsociados > 0) {
            return response()->json([
                'success' => false,
                'message' => "No se puede eliminar: la categoría tiene {$productosAsociados} producto(s)/modelo(s) asociados.",
            ], 422);
        }

        $categoria->delete();

        return response()->json([
            'success' => true,
            'message' => 'Categoría eliminada correctamente',
        ]);
    }
}
