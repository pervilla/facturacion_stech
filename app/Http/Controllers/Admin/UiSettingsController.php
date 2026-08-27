<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class UiSettingsController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'theme'         => 'sometimes|in:light,dark,system',
            'density'       => 'sometimes|in:compact,comfortable,spacious',
            'layout'        => 'sometimes|in:sidebar,topnav',
            'container'     => 'sometimes|in:fluid,boxed',
            'sidebar_theme' => 'sometimes|in:light,dark',
        ]);

        foreach ($validated as $key => $value) {
            session(["ui_{$key}" => $value]);
        }

        // Mantener sincronizado el modo oscuro nativo de AdminLTE con el tema
        // elegido (Light/Dark/System) para evitar estados contradictorios.
        if (array_key_exists('theme', $validated)) {
            session(['adminlte_dark_mode' => $validated['theme'] === 'dark']);
        }

        return response()->json(['ok' => true]);
    }
}
