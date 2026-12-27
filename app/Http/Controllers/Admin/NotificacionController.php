<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificacionController extends Controller
{
    public function index()
    {
        $notificaciones = Auth::user()->notifications()->latest()->take(100)->get();

        return view('admin.notificaciones.index', compact('notificaciones'));
    }

    public function leer($id)
    {
        $notificacion = Auth::user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        return response()->json(['success' => true]);
    }

    public function leerTodas()
    {
        Auth::user()->unreadNotifications->markAsRead();

        return response()->json(['success' => true]);
    }

    /**
     * Notificaciones para la campana del navbar (contador + últimas 8).
     */
    public function noLeidas()
    {
        $user = Auth::user();

        $items = $user->notifications()->latest()->take(8)->get()->map(function ($n) {
            $data = $n->data ?? [];

            return [
                'id' => $n->id,
                'titulo' => $data['titulo'] ?? 'Notificación',
                'mensaje' => $data['mensaje'] ?? '',
                'url' => $data['url'] ?? null,
                'leida' => $n->read_at !== null,
                'fecha' => $n->created_at ? $n->created_at->diffForHumans() : '',
            ];
        })->values();

        return response()->json([
            'no_leidas' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }
}
