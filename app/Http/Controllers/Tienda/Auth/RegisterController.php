<?php

namespace App\Http\Controllers\Tienda\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClienteEcommerce;
use App\Notifications\BienvenidaCliente;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    /**
     * Mostrar formulario de registro
     */
    public function showRegistrationForm()
    {
        if (auth('cliente')->check()) {
            return redirect()->route('tienda.cuenta.index');
        }

        return view('tienda.auth.register');
    }

    /**
     * Procesar registro
     */
    public function register(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'email' => 'required|string|email|max:100|unique:clientes_ecommerce',
            'password' => ['required', 'confirmed', Password::min(6)],
            'telefono' => 'nullable|string|max:20',
            'dni' => 'nullable|string|size:8|unique:clientes_ecommerce',
            'fecha_nacimiento' => 'nullable|date|before:today',
            'genero' => 'nullable|in:M,F,O',
            'terminos' => 'required|accepted',
        ], [
            'nombre.required' => 'El nombre es obligatorio',
            'apellidos.required' => 'Los apellidos son obligatorios',
            'email.required' => 'El email es obligatorio',
            'email.unique' => 'Ya existe una cuenta con este email',
            'password.required' => 'La contraseña es obligatoria',
            'password.confirmed' => 'Las contraseñas no coinciden',
            'dni.size' => 'El DNI debe tener 8 dígitos',
            'dni.unique' => 'Ya existe una cuenta con este DNI',
            'terminos.accepted' => 'Debes aceptar los términos y condiciones',
        ]);

        // Crear el cliente
        $cliente = ClienteEcommerce::create([
            'nombre' => $request->nombre,
            'apellidos' => $request->apellidos,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'telefono' => $request->telefono,
            'dni' => $request->dni,
            'fecha_nacimiento' => $request->fecha_nacimiento,
            'genero' => $request->genero,
            'activo' => true,
        ]);

        // Autenticar automáticamente
        Auth::guard('cliente')->login($cliente);

        // Actualizar último acceso
        $cliente->actualizarUltimoAcceso();

        // Transferir carrito de sesión si existe
        $this->transferirCarritoSesion();

        // Enviar email de bienvenida
        $cliente->notify(new BienvenidaCliente());

        return redirect()->route('tienda.cuenta.index')
                        ->with('success', "¡Bienvenido {$cliente->nombre}! Tu cuenta ha sido creada exitosamente.");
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
