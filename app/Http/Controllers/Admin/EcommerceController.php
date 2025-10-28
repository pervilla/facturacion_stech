<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use App\Models\CategoriaEcommerce;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EcommerceController extends Controller
{
    /**
     * Mostrar lista de productos para e-commerce
     */
    public function index(Request $request)
    {
        $query = ProductoEcommerce::with(['producto', 'categorias']);

        // Filtros
        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->whereHas('producto', function ($q) use ($buscar) {
                $q->where('prod_nombre', 'like', "%{$buscar}%")
                  ->orWhere('prod_codigo', 'like', "%{$buscar}%");
            });
        }

        if ($request->filled('categoria')) {
            $query->whereHas('categorias', function ($q) use ($request) {
                $q->where('categoria_ecommerce_id', $request->categoria);
            });
        }

        if ($request->filled('estado')) {
            if ($request->estado === 'activo') {
                $query->where('activo', true);
            } elseif ($request->estado === 'inactivo') {
                $query->where('activo', false);
            } elseif ($request->estado === 'destacado') {
                $query->where('destacado', true);
            } elseif ($request->estado === 'banner') {
                $query->where('banner_principal', true);
            }
        }

        $productos = $query->orderBy('orden')->orderBy('created_at', 'desc')->paginate(20);
        $categorias = CategoriaEcommerce::activas()->orderBy('nombre')->get();

        return view('admin.ecommerce.productos.index', compact('productos', 'categorias'));
    }

    /**
     * Mostrar productos disponibles para agregar al e-commerce
     */
    public function productosDisponibles(Request $request)
    {
        $query = Producto::whereNotIn('prod_id', function ($q) {
            $q->select('producto_id')->from('productos_ecommerce');
        });

        if ($request->filled('buscar')) {
            $buscar = $request->buscar;
            $query->where(function ($q) use ($buscar) {
                $q->where('prod_nombre', 'like', "%{$buscar}%")
                  ->orWhere('prod_codigo', 'like', "%{$buscar}%");
            });
        }

        $productos = $query->where('prod_stock', '>', 0)
                          ->orderBy('prod_nombre')
                          ->paginate(20);

        return view('admin.ecommerce.productos.disponibles', compact('productos'));
    }

    /**
     * Agregar producto al e-commerce
     */
    public function agregarProducto(Request $request, $productoId)
    {
        $producto = Producto::findOrFail($productoId);

        // Verificar si ya existe
        if (ProductoEcommerce::where('producto_id', $productoId)->exists()) {
            return redirect()->back()->with('error', 'El producto ya está en el e-commerce');
        }

        $productoEcommerce = ProductoEcommerce::create([
            'producto_id' => $productoId,
            'activo' => true,
            'destacado' => false,
            'banner_principal' => false,
            'orden' => ProductoEcommerce::max('orden') + 1,
            'precio_online' => $producto->prod_precio_venta_1,
            'stock_minimo' => 0,
            'descripcion_corta' => Str::limit($producto->prod_nombre, 100),
            'descripcion_larga' => $producto->prod_nombre,
            'imagenes' => [],
            'tags' => []
        ]);

        return redirect()->route('admin.ecommerce.productos.edit', $productoEcommerce)
                        ->with('success', 'Producto agregado al e-commerce. Configura los detalles.');
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(ProductoEcommerce $producto)
    {
        $producto->load(['producto', 'categorias']);
        $categorias = CategoriaEcommerce::activas()->orderBy('nombre')->get();
        $categoriasSeleccionadas = $producto->categorias->pluck('id')->toArray();

        return view('admin.ecommerce.productos.edit', compact('producto', 'categorias', 'categoriasSeleccionadas'));
    }

    /**
     * Actualizar producto e-commerce
     */
    public function update(Request $request, ProductoEcommerce $producto)
    {
        $request->validate([
            'activo' => 'boolean',
            'destacado' => 'boolean',
            'banner_principal' => 'boolean',
            'orden' => 'integer|min:0',
            'precio_online' => 'nullable|numeric|min:0',
            'stock_minimo' => 'integer|min:0',
            'descripcion_corta' => 'nullable|string|max:255',
            'descripcion_larga' => 'nullable|string',
            'categorias' => 'array',
            'categorias.*' => 'exists:categorias_ecommerce,id',
            'tags' => 'nullable|string',
            'imagenes.*' => 'image|mimes:jpeg,png,jpg,gif|max:2048'
        ]);

        // Actualizar datos básicos
        $producto->update([
            'activo' => $request->boolean('activo'),
            'destacado' => $request->boolean('destacado'),
            'banner_principal' => $request->boolean('banner_principal'),
            'orden' => $request->orden ?? 0,
            'precio_online' => $request->precio_online,
            'stock_minimo' => $request->stock_minimo ?? 0,
            'descripcion_corta' => $request->descripcion_corta,
            'descripcion_larga' => $request->descripcion_larga,
            'tags' => $request->tags ? explode(',', $request->tags) : []
        ]);

        // Actualizar categorías
        if ($request->has('categorias')) {
            $producto->categorias()->sync($request->categorias);
        } else {
            $producto->categorias()->detach();
        }

        // Manejar imágenes
        if ($request->hasFile('imagenes')) {
            $imagenes = $producto->imagenes ?? [];
            
            foreach ($request->file('imagenes') as $imagen) {
                $nombreArchivo = time() . '_' . Str::random(10) . '.' . $imagen->getClientOriginalExtension();
                $ruta = $imagen->storeAs('productos/ecommerce', $nombreArchivo, 'public');
                $imagenes[] = '/storage/' . $ruta;
            }
            
            $producto->update(['imagenes' => $imagenes]);
        }

        return redirect()->route('admin.ecommerce.productos.index')
                        ->with('success', 'Producto actualizado correctamente');
    }

    /**
     * Eliminar producto del e-commerce
     */
    public function destroy(ProductoEcommerce $producto)
    {
        // Eliminar imágenes
        if ($producto->imagenes) {
            foreach ($producto->imagenes as $imagen) {
                $ruta = str_replace('/storage/', '', $imagen);
                Storage::disk('public')->delete($ruta);
            }
        }

        $producto->delete();

        return redirect()->route('admin.ecommerce.productos.index')
                        ->with('success', 'Producto eliminado del e-commerce');
    }

    /**
     * Eliminar imagen específica
     */
    public function eliminarImagen(ProductoEcommerce $producto, $indice)
    {
        $imagenes = $producto->imagenes ?? [];
        
        if (isset($imagenes[$indice])) {
            // Eliminar archivo
            $ruta = str_replace('/storage/', '', $imagenes[$indice]);
            Storage::disk('public')->delete($ruta);
            
            // Remover de array
            unset($imagenes[$indice]);
            $imagenes = array_values($imagenes); // Reindexar
            
            $producto->update(['imagenes' => $imagenes]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Actualizar orden de productos
     */
    public function actualizarOrden(Request $request)
    {
        $request->validate([
            'productos' => 'required|array',
            'productos.*.id' => 'required|exists:productos_ecommerce,id',
            'productos.*.orden' => 'required|integer|min:0'
        ]);

        foreach ($request->productos as $item) {
            ProductoEcommerce::where('id', $item['id'])->update(['orden' => $item['orden']]);
        }

        return response()->json(['success' => true, 'message' => 'Orden actualizado correctamente']);
    }

    /**
     * Toggle estado activo
     */
    public function toggleActivo(ProductoEcommerce $producto)
    {
        $producto->update(['activo' => !$producto->activo]);
        
        $estado = $producto->activo ? 'activado' : 'desactivado';
        return response()->json(['success' => true, 'message' => "Producto {$estado} correctamente"]);
    }

    /**
     * Toggle destacado
     */
    public function toggleDestacado(ProductoEcommerce $producto)
    {
        $producto->update(['destacado' => !$producto->destacado]);
        
        $estado = $producto->destacado ? 'marcado como destacado' : 'removido de destacados';
        return response()->json(['success' => true, 'message' => "Producto {$estado}"]);
    }

    /**
     * Toggle banner principal
     */
    public function toggleBanner(ProductoEcommerce $producto)
    {
        // Si se va a activar, desactivar otros banners
        if (!$producto->banner_principal) {
            ProductoEcommerce::where('banner_principal', true)->update(['banner_principal' => false]);
        }
        
        $producto->update(['banner_principal' => !$producto->banner_principal]);
        
        $estado = $producto->banner_principal ? 'agregado al banner principal' : 'removido del banner principal';
        return response()->json(['success' => true, 'message' => "Producto {$estado}"]);
    }
}
