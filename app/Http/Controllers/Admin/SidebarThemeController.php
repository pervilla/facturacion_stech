<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SidebarThemeController extends Controller
{
    public function toggle(Request $request)
    {
        $theme = $request->input('theme') === 'light' ? 'light' : 'dark';
        session(['adminlte_sidebar_theme' => $theme]);
        return response()->json(['ok' => true, 'theme' => $theme]);
    }
}
