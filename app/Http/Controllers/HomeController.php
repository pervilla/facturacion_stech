<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        // Verificar si el usuario tiene rol de Administrador
        if (auth()->user()->hasRole('Administrador')) {
            return view('home');
        }
        
        // Para usuarios sin privilegios de admin
        return view('home-user');
    }
}
