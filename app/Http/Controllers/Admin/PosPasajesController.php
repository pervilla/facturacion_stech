<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comprobante;
use App\Models\Igv;
use App\Models\Item;
use App\Models\Producto;
use App\Models\TipoCliente;
use App\Models\TipoDocumento;
use App\Models\Categorium;
use Illuminate\Http\Request;
use Yajra\DataTables\Datatables;

class PosPasajesController extends Controller
{
    public function index(Request $request)
    {
        if (!$request->session()->has('almacen')) {           
            return redirect()->route("admin.caja.ingreso.index")->withSuccess('Se asignaron los permisos correctamente');
        }
        if (empty($request->comprobante_id)) {
            $comprobante_id = Comprobante::insertGetId(
                [
                    'alm_id' => session('almacen'),
                    'caj_nro' => session('caja'),
                    'empleado_insert' => auth()->user()->id,
                    'comprobante_anticipo_usado' => 0,
                    'comprobante_anticipo' => 0,
                    'condicion_venta' => '',
                    'incluye_igv' => 0
                ]
            );
            $data['comprobante_id'] = $comprobante_id;
            $igv = Igv::where('activo','activo')->value('valor');
            session(['igv' => $igv]);
            session(['tipo_igv_id' => $igv>0?1:8]);
        }else{
            $data['comprobante_id'] = $request->comprobante_id;
        }

        $data['tipo_documentos'] = TipoDocumento::where('pos', 1)
        ->join('ser_nums', 'ser_nums.tipo_documento_id', '=', 'tipo_documentos.id')
        ->where('ser_nums.almacen_id', session('almacen'))
        ->get();
        $data['tipo_clientes']=TipoCliente::all();
        $data['productos'] = Producto::all()->where('prod_estado','=','1');
        $data['categorias'] = Categorium::all()->where('cat_funcion','=','0');
        
        return view('admin.pos.index', $data);
    }
    
    public function listprod(Request $request)
    {
        $cliente = Item::where('comprobante_id', $request->comprobante_id)->get();
        return Datatables::of($cliente)->toJson();
    }
    public function store(Request $request)
    {
        Item::updateOrCreate(
            [
                'comprobante_id' => $request->comprobante_id, 'producto_id' => $request->producto_id
            ],
            [

                'descripcion' => $request->descripcion,
                'categoria_id' => $request->categoria_id,
                'unidad_id' => $request->unidad_id,
                'cantidad' => $request->cantidad,
                'tipo_igv_id' => $request->tipo_igv_id,
                'precio_base' => $request->precio_base,
                'importe' => $request->importe,
                'subtotal' => $request->subtotal,
                'igv' => $request->igv,
                'total' => $request->total,
                'eliminado' => 0,
                'descuento' => $request->descuento
            ]
        );
        return response()->json(['success' => 'Producto guardado.']);
    }
}
