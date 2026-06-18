<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;

class VozController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['admin', 'Administrador'])) {
            $almacenes = Almacene::where('alm_estado', 1)->get();
        } else {
            $almacenes = $user->almacenes()->where('alm_estado', 1)->get();
        }

        $almacenActual = null;
        if ($almacenes->isNotEmpty()) {
            $almacenActual = $almacenes->first();
        }

        return view('admin.voz.index', compact('almacenes', 'almacenActual'));
    }
}
