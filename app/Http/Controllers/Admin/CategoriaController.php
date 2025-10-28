<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categorium;
use Illuminate\Http\Request;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Str;

class CategoriaController extends Controller
{
    public function index()
    {
        return view('admin.almacen.categorias.index');
    }
    public function list(){
        $categoria = Categorium::all();
        return DataTables::of($categoria)->toJson();
    }

    public function listSimple(){
        $categorias = Categorium::where('cat_estado', 1)
            ->select('cat_id', 'cat_nombre')
            ->orderBy('cat_nombre')
            ->get();
        return response()->json($categorias);
    }
    public function store(Request $request){
        Categorium::updateOrCreate(
            [
                'cat_id' => $request->cat_id
            ],
            [
                'cat_nombre' => Str::upper($request->descripcion),
                'cat_estado' => $request->estado,
                'cat_funcion' => $request->funcion
            ]
        );
    }
}
