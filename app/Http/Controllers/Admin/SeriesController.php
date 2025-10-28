<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use Illuminate\Http\Request;
use App\Models\SerNum;
use App\Models\TipoDocumento;
use App\Models\Empresa;
class SeriesController extends Controller
{
    public function index(){


        $data['tipo_documentos']=TipoDocumento::leftJoin('ser_nums', 'tipo_documentos.id', '=', 'ser_nums.tipo_documento_id')
        ->get();

        $data['serNums']=SerNum::where('almacen_id',1)->get();
        $data['empresa']['id']=1;
        return view('admin.configuracion.index_series',$data);
    }

    public function selecMaximoNumero(Request $request){

        $numero = Comprobante::where('tipo_documento_id', $request->tipo_documento_id)
        ->where('alm_id', session('almacen'))
        ->max('numero');
        return $numero>0?$numero+1:1;
    }


}
