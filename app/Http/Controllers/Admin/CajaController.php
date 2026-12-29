<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CajaMovimiento;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Models\Almacene;
use App\Models\Caja;
use App\Models\CajaMotivo;
use App\Models\User;
use App\Models\Comprobante;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Datatables;
use Illuminate\Support\Facades\Session;
class CajaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $color = 'default';
        $responsable = '';
        $IDresponsable = 0;
        $hiddenT  = false;
        $almacenes = Almacene::join('almacen_user','almacen_user.alm_id','=','almacenes.alm_id')
        ->where('almacen_user.id_user','=',auth()->user()->id)
        ->where('almacenes.alm_estado', 1)
        ->get();

        $motivo_gasto = CajaMotivo::all();
        $IDalmacen = Session::get('almacen', 0); // Si no existe 'almacen', devuelve 0.
        $IDcajas = Session::get('caja', 0); // Si no existe 'caja', devuelve 0.

        $cajas = DB::table('cajas')
            ->leftJoin('users', 'users.id', '=', 'CAJ_CODVEN')
            ->whereDate('CAJ_FECHA', Carbon::now()->format('Y-m-d'))
            ->where('CAJ_ALMACEN', $IDalmacen)
            ->where('CAJ_ESTADO', 1)
            ->get();

        $movimientos = DB::table('caja_movimientos')
            ->leftJoin('caja_motivos', 'caja_motivos.id', '=', 'CMV_TIPO')
            ->where('CMV_CAJA', $IDcajas)
            ->get();

        $users = User::all();


        return view('admin.caja.cajaIngreso', compact('color', 'motivo_gasto', 'users', 'almacenes', 'IDalmacen', 'cajas', 'responsable', 'IDresponsable', 'hiddenT', 'movimientos'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $today = Carbon::now()->toDateString();
        $caja = DB::table('cajas')
            ->where('CAJ_ALMACEN', $id)
            ->whereDate('CAJ_FECHA', $today)
            ->where('CAJ_ESTADO', 1)
            ->first();
    
        if (!$caja) {
            $caja = Caja::create([
                'CAJ_ALMACEN' => $id,
                'CAJ_ESTADO' => 1,
                'CAJ_FECHA' => $today
            ]);
        }    

        Session::put([
            'almacen' =>  $caja->CAJ_ALMACEN,
            'caja' => $caja->CAJ_NRO
        ]);
        Session::forget('comprobante_id');
        $redireccion = session('redireccion');
        switch ($redireccion) {
            case 'pos':
                return redirect()->route('admin.pos.index');        
            case 'kardex':
                return redirect()->route('admin.movimiento.nuevo');       
            case 'importar':
                    return redirect()->route('admin.compras.sunat.importar');   
            default:
                return redirect()->back();                
        }
        
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $caja = Caja::findOrFail($id);

        $data = $request->validate([
            'CAJ_EFECTIVO' => 'nullable|numeric|min:0',
            'CAJ_ESTADO' => 'nullable|integer|in:0,1',
            'CAJ_CODVEN' => 'nullable|integer|exists:users,id',
        ]);

        $caja->update(array_filter($data, fn ($value) => $value !== null));

        return redirect()->route('admin.caja.ingreso.index')
            ->with('success', 'Caja actualizada correctamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function listado(int $alm = 0, int $mes = 0, int $anio = 0)
    {
        $IDalmacen = $alm != 0 ? $alm : session('almacen');
        $mes = $mes != 0 ? $mes : Carbon::now()->format('m');
        $anio = $anio != 0 ? $anio : Carbon::now()->format('Y');
        $cajas = Caja::leftJoin('users', 'users.id', '=', 'CAJ_CODVEN')
            ->whereYear('CAJ_FECHA', '=', $anio)
            ->whereMonth('CAJ_FECHA', '=', $mes)
            ->where('CAJ_ALMACEN', $IDalmacen)
            ->get();
        $almacenes = Almacene::all();
        $motivo_gasto = CajaMotivo::all();
        $color = 'default';
        $users = User::all();
        return view('admin.caja.cajaListado', compact('cajas', 'IDalmacen', 'mes', 'anio', 'almacenes', 'motivo_gasto', 'color', 'users'));
    }

    public function responsable(Request $request, $id)
    {
        $cajas = DB::table('cajas')
            ->updateOrInsert(
                ['CAJ_NRO' => $id, 'CAJ_ALMACEN' => session('almacen')],
                ['CAJ_CODVEN' => $request->responsable, 'CAJ_FECHA' => Carbon::now()]
            );
        return response()->json(['success' => $cajas]);
    }

    public function movimientos(Request $request, $id)
    {
        $movi = DB::table('caja_movimientos')
            ->updateOrInsert(
                ['CMV_CAJA' => $id, 'CMV_TIPO' => $request->cmv_tipo],
                ['CMV_CODVEN' => $request->cmv_codven, 'CMV_DESCRIPCION' => Str::upper($request->cmv_descri), 'CMV_MONTO' => $request->cvm_monto]
            );
        return response()->json(['success' => $movi]);
    }
    public function ultimaventa()
    {
        $ultima = Comprobante::where('comprobantes.alm_id', session('almacen'))
            ->whereDate('fecha_insert', Carbon::now()->format('Y-m-d'))
            ->whereNotNull('numero')
            ->orderBy('id', 'desc')
            ->first();
        return response()->json(['success' => $ultima]);
    }
    public function cerrarcaja(Request $request)
    {
        $cajas = Caja::where('CAJ_NRO', session('caja'))
            ->update([
                'CAJ_NUMOPER' => $request->ID_COMPROBANTE,
                'CAJ_NUMSER' => "$request->CAJ_NUMSER",
                'CAJ_NUMFAC' => $request->CAJ_NUMFAC,
                'CAJ_EFECTIVO' => $request->CAJ_EFECTIVO,
                'CAJ_ESTADO' => 0,
            ]);
        if ($cajas == true) {
            session(['caja' =>  0]);
            session(['almacen' =>  0]);
        }
        return response()->json(['success' => $cajas]);
    }
    public function ver_caja(int $id,int $print){
        $data['local'] = session('almacen');        
        $data['print'] = $print;        
        $data['path'] = '';//route('admin.caja.ver_caja', [$id,1]);
        $data['nrocaja'] =  $id;
        $data['caja'] = Caja::find($id);
        $data['usuario'] = User::find( $data['caja']->CAJ_CODVEN)->name;
        /** @var \App\Models\User */
        $user = Auth::user(); 
        if($user->hasRole('admin')||date('d/m/Y', strtotime($data['caja'][0]->CAJ_FECHA))==date('d/m/Y')){             
            $data['total']=Comprobante::where('caj_nro',$id)->whereIn('tipo_documento_id', [1,3,100])->sum('total_a_pagar');
            $data['movimientos'] = CajaMovimiento::join('caja_motivos', 'caja_motivos.id', '=', 'caja_movimientos.CMV_TIPO')
            ->where('CMV_CAJA',$id)->get();
            return view('admin.caja.reporteCaja', compact('data'));
        }else{ 
            echo "No tiene permisos";  
        }
    }
    public function print_caja(Request $request){
        $data['local'] = session('almacen');        
        $data['print'] = '';
        $data['revisado'] = '';         
        $data['path'] = '';//route('admin.caja.ver_caja', [$id,1]);
        $data['nrocaja'] =  $request->id;
        $data['caja'] = Caja::find($request->id);
        $data['usuario'] = User::find( $data['caja']->CAJ_CODVEN)->name;
        /** @var \App\Models\User */
        $user = Auth::user(); 
        if($user->hasRole('admin')||date('d/m/Y', strtotime($data['caja'][0]->CAJ_FECHA))==date('d/m/Y')){             
            $data['total']=Comprobante::where('caj_nro',$request->id)->whereIn('tipo_documento_id', [1,3,100])->sum('total_a_pagar');
            $data['movimientos'] = CajaMovimiento::join('caja_motivos', 'caja_motivos.id', '=', 'caja_movimientos.CMV_TIPO')
            ->where('CMV_CAJA',$request->id)->get();
            return response()->json(['success' => 'Comprobante guardado.','datos'=>$data]);
        }else{ 
            echo "No tiene permisos";  
        }
    }
    public function get_cajas_dia(Request $request){
        $Caja = Caja::find($request->id);        
        if(!$Caja){$cajas = array();}else{$cajas = $Caja;};
        return response()->json($cajas);
    }
    public function listar_movimientos(Request $request){     
        $movimientos = CajaMovimiento::join('caja_motivos', 'caja_motivos.id', '=', 'caja_movimientos.CMV_TIPO')
        ->where('CMV_CAJA',$request->id)->get();
        return DataTables::of($movimientos)->toJson();
    }
    public function editar_caja3(Request $request){
        $cajas = Caja::where('CAJ_NRO', $request->id)
        ->update([
            'CAJ_EFECTIVO' => $request->CAJ_EFECTIVO
        ]);
        return $cajas;
    }
    public function eliminarcaja(Request $request){        
        $cajas = Caja::where('CAJ_NRO', $request->id)->delete();
        $cajas = CajaMovimiento::where('CMV_CAJA', $request->id)->delete();
        return $cajas;
    }
    public function eliminar_movimiento(Request $request){
        $cajas = CajaMovimiento::where('CMV_NRO', $request->id)->delete();
        return $cajas;
    }
}
