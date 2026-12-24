<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Empresa;
use App\Models\Producto;
use App\Models\RequerimientoProduccion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PedidoProduccionController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $almacenes = $this->almacenesUsuario($user);
        $almacen = $almacenes->first();
        $productos = $this->productosDisponibles();
        $categorias = $productos->pluck('categoria')->unique()->sort()->values();
        $whatsapp = $this->whatsappNumber();

        return view('portal.index', [
            'user' => $user,
            'almacen' => $almacen,
            'almacenes' => $almacenes,
            'productos' => $productos,
            'categorias' => $categorias,
            'whatsapp' => $whatsapp,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'almacen_id' => 'required|integer|exists:almacenes,alm_id',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|integer|exists:productos,prod_id',
            'items.*.cantidad' => 'required|numeric|min:0.01',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $permitidos = $this->almacenesUsuario($user)->pluck('alm_id')->map(fn ($id) => (int) $id)->all();
        $almacenId = (int) $data['almacen_id'];

        if (! in_array($almacenId, $permitidos, true)) {
            return response()->json([
                'success' => false,
                'message' => 'El almacén seleccionado no está asignado a tu usuario.',
            ], 422);
        }

        $almacen = Almacene::findOrFail($almacenId);

        $cantidades = [];
        foreach ($data['items'] as $item) {
            $id = (int) $item['producto_id'];
            $cantidad = (float) $item['cantidad'];
            if ($cantidad > 0) {
                $cantidades[$id] = ($cantidades[$id] ?? 0) + $cantidad;
            }
        }

        if (empty($cantidades)) {
            return response()->json([
                'success' => false,
                'message' => 'Agrega al menos un producto con cantidad válida.',
            ], 422);
        }

        $productos = Producto::active()
            ->where('prod_es_insumo', 0)
            ->whereHas('receta')
            ->with('unidades.medida')
            ->whereIn('prod_id', array_keys($cantidades))
            ->get()
            ->keyBy('prod_id');

        if ($productos->count() !== count($cantidades)) {
            return response()->json([
                'success' => false,
                'message' => 'Uno de los productos ya no está disponible o no tiene receta activa.',
            ], 422);
        }

        $creados = [];
        DB::transaction(function () use ($cantidades, $almacen, $user, $data, &$creados) {
            foreach ($cantidades as $prodId => $cantidad) {
                $creados[] = RequerimientoProduccion::create([
                    'empresa_id' => $almacen->empresa_id ?? null,
                    'producto_id' => $prodId,
                    'cantidad' => $cantidad,
                    'almacen_id' => $almacen->alm_id,
                    'usuario_id' => $user->id,
                    'estado' => 'PENDIENTE',
                    'origen' => 'TIENDA',
                    'observaciones' => $data['observaciones'] ?? null,
                ]);
            }
        });

        $lineas = [
            'Pedido de tienda: '.$user->name,
            'Almacén destino: '.$almacen->alm_nombre,
            'Fecha: '.now()->format('d/m/Y H:i'),
            '',
        ];

        foreach ($cantidades as $prodId => $cantidad) {
            $producto = $productos->get($prodId);
            $unidad = $producto->unidadPrincipal();
            $unidadNombre = $unidad && $unidad->medida ? $unidad->medida->medida_nombre : 'UND';
            $cantidadTexto = rtrim(rtrim(number_format($cantidad, 2, '.', ''), '0'), '.');
            $lineas[] = '- '.$cantidadTexto.' x '.$producto->prod_nombre.' ('.$unidadNombre.')';
        }

        if (! empty($data['observaciones'])) {
            $lineas[] = '';
            $lineas[] = 'Obs: '.$data['observaciones'];
        }

        try {
            $destinatarios = \App\Models\User::permission('produccion.gestionar')->get();
            foreach ($destinatarios as $destinatario) {
                $destinatario->notify(new \App\Notifications\NotificacionInterna(
                    'Nuevo requerimiento de producción',
                    $user->name.' solicitó producción para '.$almacen->alm_nombre.'.',
                    route('admin.requerimientos.index')
                ));
            }
        } catch (\Throwable $e) {
            \Log::warning('No se pudo notificar requerimiento: '.$e->getMessage());
        }

        $resumen = implode("\n", $lineas);
        $whatsapp = $this->whatsappNumber();
        $whatsappUrl = $whatsapp ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($resumen) : null;

        return response()->json([
            'success' => true,
            'message' => 'Requerimiento enviado. Producción lo revisará y aprobará.',
            'requerimiento_ids' => collect($creados)->pluck('id')->all(),
            'resumen' => $resumen,
            'whatsapp_url' => $whatsappUrl,
            'items_count' => count($cantidades),
            'total_unidades' => array_sum($cantidades),
        ]);
    }

    public function historial()
    {
        $requerimientos = RequerimientoProduccion::with(['producto.unidades.medida', 'almacen'])
            ->where('usuario_id', Auth::id())
            ->orderByDesc('created_at')
            ->take(100)
            ->get()
            ->map(function ($r) {
                $unidad = $r->producto ? $r->producto->unidadPrincipal() : null;

                return [
                    'id' => $r->id,
                    'producto' => $r->producto->prod_nombre ?? '—',
                    'cantidad' => (float) $r->cantidad,
                    'unidad' => $unidad && $unidad->medida ? $unidad->medida->medida_nombre : 'UND',
                    'almacen' => $r->almacen->alm_nombre ?? '—',
                    'estado' => $r->estado,
                    'fecha' => $r->created_at ? \Carbon\Carbon::parse($r->created_at)->format('d/m/Y H:i') : '—',
                    'observaciones' => $r->observaciones,
                ];
            });

        return view('portal.historial', [
            'requerimientos' => $requerimientos,
        ]);
    }

    private function almacenesUsuario($user)
    {
        $almacenes = $user->almacenes()
            ->where('almacenes.alm_estado', 1)
            ->orderByDesc('almacenes.alm_principal')
            ->orderBy('almacenes.alm_nombre')
            ->get();

        if ($almacenes->isEmpty()) {
            $almacenes = $user->almacenes()->orderBy('almacenes.alm_nombre')->get();
        }

        return $almacenes->unique('alm_id')->values();
    }

    private function productosDisponibles()
    {
        return Producto::active()
            ->where('prod_es_insumo', 0)
            ->whereHas('receta')
            ->with(['categoria', 'unidades.medida'])
            ->orderBy('prod_nombre')
            ->get()
            ->map(function ($producto) {
                $unidad = $producto->unidadPrincipal();

                return [
                    'id' => $producto->prod_id,
                    'nombre' => $producto->prod_nombre,
                    'categoria' => $producto->categoria->cat_nombre ?? 'General',
                    'unidad' => $unidad && $unidad->medida ? $unidad->medida->medida_nombre : 'UNIDAD',
                    'precio' => $unidad ? (float) $unidad->precio : 0,
                ];
            })
            ->values();
    }

    private function whatsappNumber(): string
    {
        $empresa = Empresa::first();
        $raw = config('services.pedidos.whatsapp') ?: ($empresa->telefono_movil ?? $empresa->telefono_fijo ?? '');
        $numero = preg_replace('/\D+/', '', (string) $raw);

        if (strlen($numero) === 9 && str_starts_with($numero, '9')) {
            $numero = '51'.$numero;
        }

        return $numero;
    }
}
