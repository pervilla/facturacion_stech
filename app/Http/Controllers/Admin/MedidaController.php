<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Medida;
use Illuminate\Http\Request;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Str;

class MedidaController extends Controller
{
    public function index()
    {
        return view('admin.almacen.medidas.index');
    }
    public function list(){
        $medida = Medida::all();
        return DataTables::of($medida)->toJson();
    }
    public function store(Request $request){
        Medida::updateOrCreate(
            [
                'medida_id' => $request->medida_id
            ],
            [
                //'medida_codigo_unidad' => Str::upper($request->unidad),
                //'medida_nombre' => Str::upper($request->descripcion),
                'medida_activo' => $request->estado
            ]
        );
    }
}
