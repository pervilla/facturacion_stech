<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CategoriaEcommerceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categorias = CategoriaEcommerce::withCount('productos')
                                      ->orderBy('orden')
                                      ->orderBy('nombre')
                                      ->get();

        return view('admin.ecommerce.categorias.index', compact('categorias'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.ecommerce.categorias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias_ecommerce,nombre',
            'descripcion' => 'nullable|string',
            'color' => 'required|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'orden' => 'integer|min:0',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->only(['nombre', 'descripcion', 'color', 'orden']);
        $data['activo'] = $request->boolean('activo', true);
        $data['slug'] = Str::slug($request->nombre);

        // Manejar imagen
        if ($request->hasFile('imagen')) {
            $imagen = $request->file('imagen');
            $nombreArchivo = time() . '_' . Str::random(10) . '.' . $imagen->getClientOriginalExtension();
            $ruta = $imagen->storeAs('categorias/ecommerce', $nombreArchivo, 'public');
            $data['imagen'] = '/storage/' . $ruta;
        }

        // Si no se especifica orden, usar el siguiente disponible
        if (!isset($data['orden'])) {
            $data['orden'] = CategoriaEcommerce::max('orden') + 1;
        }

        CategoriaEcommerce::create($data);

        return redirect()->route('admin.ecommerce.categorias.index')
                        ->with('success', 'Categoría creada exitosamente');
    }

    /**
     * Display the specified resource.
     */
    public function show(CategoriaEcommerce $categoria)
    {
        $categoria->load(['productos.producto']);
        
        return view('admin.ecommerce.categorias.show', compact('categoria'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(CategoriaEcommerce $categoria)
    {
        return view('admin.ecommerce.categorias.edit', compact('categoria'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, CategoriaEcommerce $categoria)
    {
        $request->validate([
            'nombre' => 'required|string|max:100|unique:categorias_ecommerce,nombre,' . $categoria->id,
            'descripcion' => 'nullable|string',
            'color' => 'required|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
            'orden' => 'integer|min:0',
            'imagen' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        $data = $request->only(['nombre', 'descripcion', 'color', 'orden']);
        $data['activo'] = $request->boolean('activo');
        $data['slug'] = Str::slug($request->nombre);

        // Manejar imagen
        if ($request->hasFile('imagen')) {
            // Eliminar imagen anterior
            if ($categoria->imagen) {
                $rutaAnterior = str_replace('/storage/', '', $categoria->imagen);
                Storage::disk('public')->delete($rutaAnterior);
            }

            $imagen = $request->file('imagen');
            $nombreArchivo = time() . '_' . Str::random(10) . '.' . $imagen->getClientOriginalExtension();
            $ruta = $imagen->storeAs('categorias/ecommerce', $nombreArchivo, 'public');
            $data['imagen'] = '/storage/' . $ruta;
        }

        $categoria->update($data);

        return redirect()->route('admin.ecommerce.categorias.index')
                        ->with('success', 'Categoría actualizada exitosamente');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CategoriaEcommerce $categoria)
    {
        // Verificar si tiene productos asociados
        if ($categoria->productos()->count() > 0) {
            return redirect()->back()
                           ->with('error', 'No se puede eliminar la categoría porque tiene productos asociados');
        }

        // Eliminar imagen
        if ($categoria->imagen) {
            $ruta = str_replace('/storage/', '', $categoria->imagen);
            Storage::disk('public')->delete($ruta);
        }

        $categoria->delete();

        return redirect()->route('admin.ecommerce.categorias.index')
                        ->with('success', 'Categoría eliminada exitosamente');
    }

    /**
     * Toggle estado activo
     */
    public function toggleActivo(CategoriaEcommerce $categoria)
    {
        $categoria->update(['activo' => !$categoria->activo]);
        
        $estado = $categoria->activo ? 'activada' : 'desactivada';
        return response()->json([
            'success' => true, 
            'message' => "Categoría {$estado} correctamente"
        ]);
    }

    /**
     * Actualizar orden de categorías
     */
    public function actualizarOrden(Request $request)
    {
        $request->validate([
            'categorias' => 'required|array',
            'categorias.*.id' => 'required|exists:categorias_ecommerce,id',
            'categorias.*.orden' => 'required|integer|min:0'
        ]);

        foreach ($request->categorias as $item) {
            CategoriaEcommerce::where('id', $item['id'])->update(['orden' => $item['orden']]);
        }

        return response()->json([
            'success' => true, 
            'message' => 'Orden actualizado correctamente'
        ]);
    }

    /**
     * Eliminar imagen de categoría
     */
    public function eliminarImagen(CategoriaEcommerce $categoria)
    {
        if ($categoria->imagen) {
            $ruta = str_replace('/storage/', '', $categoria->imagen);
            Storage::disk('public')->delete($ruta);
            
            $categoria->update(['imagen' => null]);
        }

        return response()->json(['success' => true]);
    }
}
