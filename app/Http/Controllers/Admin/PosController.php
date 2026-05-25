<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\CajaController;
use App\Models\Comprobante;
use App\Models\Igv;
use App\Models\Item;
use App\Models\Producto;
use App\Models\TipoCliente;
use App\Models\TipoDocumento;
use App\Models\Categorium;
use App\Models\ProductoUnidad;
use App\Models\GrupoCliente;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;

class PosController extends Controller
{
    /**
     * Punto de venta de la aplicacion.
     *
     * Recibe como parametro el id del comprobante, si no se envia se crea uno nuevo.
     * Si no se ha seleccionado un almacen se redirige a la pantalla de ingreso de almacenes.
     * La pantalla de punto de venta se divide en dos secciones, una para los productos y otra para el resumen de la venta.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request)
    {
        if (!Session::has('almacen')) {
            Session::put('redireccion', 'pos');
            return redirect()->route("admin.caja.ingreso.index")
                ->withSuccess('Se asignaron los permisos correctamente');
        }

        $comprobante_id = Session::get('comprobante_id', $request->comprobante_id);

        if ($comprobante_id === null) {
            $comprobante_id = Comprobante::insertGetId([
                'alm_id' => Session::get('almacen'),
                'caj_nro' => Session::get('caja'),
                'empleado_insert' => Auth::id(),
                'comprobante_anticipo_usado' => 0,
                'comprobante_anticipo' => 0,
                'condicion_venta' => '',
                'incluye_igv' => 0
            ]);

            $igv = Igv::where('activo', 'activo')->value('valor');
            Session::put([
                'igv' => $igv,
                'tipo_igv_id' => $igv > 0 ? 1 : 8,
            ]);
        }

        // Obtener configuración de la empresa para autorización de precios
        $almacenId = Session::get('almacen');
        $almacen = \App\Models\Almacene::with('empresa')->find($almacenId);
        $posAutorizacionPrecio = $almacen->empresa->pos_autorizacion_precio ?? true;

        // Obtener productos que no son insumos
        $productos = Producto::where('prod_estado', '1')
            ->where('prod_es_insumo', 0)
            ->where('prod_venta_rapida', 1)
            ->whereHas('unidades') // Solo productos con unidades de medida
            ->with('unidades.medida')
            ->get();

        $data = [
            'comprobante_id' => $comprobante_id,
            'almacen_actual' => $almacen,
            'tipo_documentos' => TipoDocumento::where('pos', 1)
                ->join('ser_nums', 'ser_nums.tipo_documento_id', '=', 'tipo_documentos.id')
                ->where('ser_nums.almacen_id', Session::get('almacen'))
                ->select('tipo_documentos.*', 'ser_nums.serie', 'ser_nums.almacen_id')
                ->get(),
            'tipo_clientes' => TipoCliente::all(),
            'grupos_clientes' => GrupoCliente::where('activo', true)->get(),
            'productos' => $productos, // Enviar productos filtrados
            'categorias' => Categorium::where('cat_funcion', '0')
                ->whereHas('productos', function($q) {
                    $q->where('prod_venta_rapida', 1);
                })
                ->get(),
            'pos_autorizacion_precio' => $posAutorizacionPrecio
        ];

        return view('admin.pos.index', $data);
    }

    public function listprod(Request $request)
    {
        $items = Item::where('comprobante_id', $request->comprobante_id)
            ->leftJoin('medida', 'items.unidad_id', '=', 'medida.medida_id')
            ->leftJoin('productos', 'items.producto_id', '=', 'productos.prod_id')
            ->select([
                'items.id', // Asegúrate de incluir el id del item
                'items.producto_id',
                'items.descripcion',
                'items.cantidad',
                'items.unidad_id',
                'items.importe',
                'items.igv',
                'items.total',
                'medida.medida_nombre',
                'medida.medida_id',
                'productos.prod_id',
                'productos.prod_categoria_id as categoria_id',
                'items.costo'
            ])
            ->get();
//dd($items->toSql());
        return Datatables::of($items)            
            ->addColumn('medida_select', function ($row) {
                        $medidas = ProductoUnidad::where('prod_id', $row->producto_id)
                            ->join('medida', 'producto_unidades.medida_id', '=', 'medida.medida_id')
                            ->select([
                                'medida.medida_id', 
                                'medida.medida_nombre',
                                'producto_unidades.precio',
                                'producto_unidades.costo',
                                'producto_unidades.factor_conversion'
                            ])
                            ->get();
                $options = "";
                foreach ($medidas as $medida) {
                    $selected = $row->unidad_id == $medida->medida_id ? 'selected' : '';
                    $options .= "<option value='{$medida->medida_id}' 
                                data-precio='{$medida->precio}'
                                data-factor='{$medida->factor_conversion}'
                                data-costo='{$medida->costo}'
                                {$selected}>
                                {$medida->medida_nombre}
                            </option>";
                }

                return "<select class='form-control form-control-sm medida-select' data-item-id='{$row->id}'>$options</select>";
            })
            ->rawColumns(['medida_select', 'action']) // Asegúrate de incluir todas las columnas que usan HTML
            ->toJson();
    }

    public function reenvio(Request $request)
    {
        if (!$request->session()->has('almacen')) {
            return redirect()->route("admin.caja.ingreso.index")->withSuccess('Se asignaron los permisos correctamente');
        }
        if (empty($request->comprobante_id)) {
            $comprobante_id = "";
            $data['comprobante_id'] = $comprobante_id;
            $igv = Igv::where('activo', 'activo')->value('valor');
            session(['igv' => $igv]);
            session(['tipo_igv_id' => $igv > 0 ? 1 : 8]);
        } else {
            $data['comprobante_id'] = $request->comprobante_id;
        }

        $data['tipo_documentos'] = TipoDocumento::where('pos', 1)
            ->join('ser_nums', 'ser_nums.tipo_documento_id', '=', 'tipo_documentos.id')
            ->where('ser_nums.almacen_id', session('almacen'))
            ->get();
        $data['tipo_clientes'] = TipoCliente::all();
        $data['productos'] = Producto::all()->where('prod_estado', '=', '1');
        $data['categorias'] = Categorium::all()->where('cat_funcion', '=', '0');

        return view('admin.pos.reenvio', $data);
    }
}
