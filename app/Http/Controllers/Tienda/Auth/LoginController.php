<?php

namespace App\Http\Controllers\Tienda\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClienteEcommerce;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * Mostrar formulario de login
     */
    public function showLoginForm()
    {
        if (auth('cliente')->check()) {
            return redirect()->route('tienda.cuenta.index');
        }

        return view('tienda.auth.login');
    }

    /**
     * Procesar login
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        // Verificar si el cliente existe y está activo
        $cliente = ClienteEcommerce::where('email', $credentials['email'])->first();

        if (!$cliente) {
            throw ValidationException::withMessages([
                'email' => ['No existe una cuenta con este email.'],
            ]);
        }

        if (!$cliente->activo) {
            throw ValidationException::withMessages([
                'email' => ['Tu cuenta está desactivada. Contacta al soporte.'],
            ]);
        }

        // Intentar autenticación
        if (Auth::guard('cliente')->attempt($credentials, $remember)) {
            $request->session()->regenerate();

            // Actualizar último acceso
            $cliente->actualizarUltimoAcceso();

            // Transferir carrito de sesión a base de datos si está autenticado
            $this->transferirCarritoSesion();

            $redirectTo = $request->get('redirect', route('tienda.cuenta.index'));

            return redirect()->intended($redirectTo)
                           ->with('success', "¡Bienvenido de vuelta, {$cliente->nombre}!");
        }

        throw ValidationException::withMessages([
            'email' => ['Las credenciales no coinciden con nuestros registros.'],
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        Auth::guard('cliente')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tienda.index')
                        ->with('success', 'Has cerrado sesión correctamente');
    }

    /**
     * Transferir carrito de sesión a base de datos
     */
    private function transferirCarritoSesion()
    {
        $carritoSesion = session()->get('carrito', []);

        if (!empty($carritoSesion) && auth('cliente')->check()) {
            $cliente = auth('cliente')->user();

            foreach ($carritoSesion as $productoId => $item) {
                $cliente->agregarAlCarrito($productoId, $item['cantidad']);
            }

            // Limpiar carrito de sesión
            session()->forget('carrito');
        }
    }
}
