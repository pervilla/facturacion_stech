<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\DireccionCliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class CuentaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:cliente');
    }

    public function index()
    {
        $cliente = auth('cliente')->user();

        // Cargar relaciones necesarias
        $cliente->load(['pedidos', 'carrito', 'favoritos']);

        return view('tienda.cuenta.index', compact('cliente'));
    }

    public function pedidos()
    {
        $cliente = auth('cliente')->user();

        $pedidos = Pedido::where('cliente_id', $cliente->id)
                        ->with('detalles')
                        ->orderBy('created_at', 'desc')
                        ->paginate(10);

        return view('tienda.cuenta.pedidos', compact('pedidos'));
    }

    public function verPedido($pedidoId)
    {
        $cliente = auth('cliente')->user();

        $pedido = Pedido::where('cliente_id', $cliente->id)
                       ->where('id', $pedidoId)
                       ->with(['detalles.producto'])
                       ->firstOrFail();

        return view('tienda.cuenta.pedido', compact('pedido'));
    }

    public function comprobantePago($pedidoId)
    {
        $cliente = auth('cliente')->user();

        $pedido = Pedido::where('cliente_id', $cliente->id)->findOrFail($pedidoId);
        $path = ltrim(str_replace('/storage/', '', (string) $pedido->comprobante_pago), '/');

        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }

    public function direcciones()
    {
        $cliente = auth('cliente')->user();

        $direcciones = DireccionCliente::where('cliente_id', $cliente->id)
                                      ->orderBy('predeterminada', 'desc')
                                      ->orderBy('created_at', 'desc')
                                      ->get();

        return view('tienda.cuenta.direcciones', compact('direcciones'));
    }

    public function guardarDireccion(Request $request)
    {
        $request->validate([
            'alias' => 'required|string|max:50',
            'direccion' => 'required|string|max:255',
            'referencia' => 'nullable|string|max:255',
            'distrito' => 'required|string|max:100',
            'provincia' => 'required|string|max:100',
            'departamento' => 'required|string|max:100',
            'codigo_postal' => 'nullable|string|max:10',
            'predeterminada' => 'boolean'
        ]);

        $cliente = auth('cliente')->user();

        DireccionCliente::create([
            'cliente_id' => $cliente->id,
            'alias' => $request->alias,
            'direccion' => $request->direccion,
            'referencia' => $request->referencia,
            'distrito' => $request->distrito,
            'provincia' => $request->provincia,
            'departamento' => $request->departamento,
            'codigo_postal' => $request->codigo_postal,
            'predeterminada' => $request->boolean('predeterminada', false)
        ]);

        return redirect()->back()->with('success', 'Dirección agregada correctamente');
    }

    public function favoritos()
    {
        $cliente = auth('cliente')->user();

        $favoritos = $cliente->favoritos()
                            ->with(['productoEcommerce.producto', 'productoEcommerce.categorias'])
                            ->orderBy('created_at', 'desc')
                            ->paginate(12);

        return view('tienda.cuenta.favoritos', compact('favoritos'));
    }

    public function perfil()
    {
        $cliente = auth('cliente')->user();

        return view('tienda.cuenta.perfil', compact('cliente'));
    }

    public function actualizarPerfil(Request $request)
    {
        $cliente = auth('cliente')->user();

        $request->validate([
            'nombre' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'email' => 'required|string|email|max:100|unique:clientes_ecommerce,email,' . $cliente->id,
            'telefono' => 'nullable|string|max:20',
            'dni' => 'nullable|string|size:8|unique:clientes_ecommerce,dni,' . $cliente->id,
            'fecha_nacimiento' => 'nullable|date|before:today',
            'genero' => 'nullable|in:M,F,O',
        ]);

        $cliente->update($request->only([
            'nombre', 'apellidos', 'email', 'telefono',
            'dni', 'fecha_nacimiento', 'genero'
        ]));

        return redirect()->back()->with('success', 'Perfil actualizado correctamente');
    }

    public function cambiarPassword(Request $request)
    {
        $request->validate([
            'password_actual' => 'required',
            'password' => ['required', 'confirmed', Password::min(6)],
        ]);

        $cliente = auth('cliente')->user();

        if (!Hash::check($request->password_actual, $cliente->password)) {
            return redirect()->back()->withErrors([
                'password_actual' => 'La contraseña actual no es correcta'
            ]);
        }

        $cliente->update([
            'password' => Hash::make($request->password)
        ]);

        return redirect()->back()->with('success', 'Contraseña actualizada correctamente');
    }

    /**
     * Mostrar notificaciones del cliente
     */
    public function notificaciones()
    {
        $cliente = auth('cliente')->user();

        $notificaciones = $cliente->notifications()
                                 ->orderBy('created_at', 'desc')
                                 ->paginate(15);

        return view('tienda.cuenta.notificaciones', compact('notificaciones'));
    }

    /**
     * Marcar notificación como leída
     */
    public function marcarNotificacionLeida($id)
    {
        $cliente = auth('cliente')->user();

        $notificacion = $cliente->notifications()->where('id', $id)->first();

        if ($notificacion) {
            $notificacion->markAsRead();
        }

        return response()->json(['success' => true]);
    }

    /**
     * Marcar todas las notificaciones como leídas
     */
    public function marcarTodasLeidas()
    {
        $cliente = auth('cliente')->user();

        $cliente->unreadNotifications->markAsRead();

        return redirect()->back()->with('success', 'Todas las notificaciones han sido marcadas como leídas');
    }

    /**
     * Obtener notificaciones no leídas (AJAX)
     */
    public function notificacionesNoLeidas()
    {
        $cliente = auth('cliente')->user();

        $notificaciones = $cliente->unreadNotifications()
                                 ->limit(5)
                                 ->get();

        return response()->json([
            'notificaciones' => $notificaciones->map(function ($notificacion) {
                return [
                    'id' => $notificacion->id,
                    'type' => $notificacion->type,
                    'data' => $notificacion->data,
                    'created_at' => $notificacion->created_at->diffForHumans()
                ];
            }),
            'total_no_leidas' => $cliente->unreadNotifications()->count()
        ]);
    }
}
