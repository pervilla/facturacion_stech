<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class CajaChicaController extends Controller
{
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $data = CajaChica::with('responsable')->get();
            return DataTables::of($data)
                ->addColumn('responsable', function($row){
                    return $row->responsable ? $row->responsable->name : '-';
                })
                ->addColumn('acciones', function($row){
                    $btn = '<button onclick="abrirModalMovimiento('.$row->id.')" class="btn btn-sm btn-success mr-1" title="Registrar Movimiento"><i class="fas fa-plus"></i></button>';
                    $btn .= '<button onclick="verHistorial('.$row->id.')" class="btn btn-sm btn-info" title="Ver Historial"><i class="fas fa-history"></i></button>';
                    return $btn;
                })
                ->rawColumns(['acciones'])
                ->make(true);
        }
        return view('admin.caja_chica.index');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required',
            'saldo_inicial' => 'numeric|min:0'
        ]);

        CajaChica::create([
            'nombre' => $request->nombre,
            'saldo' => $request->saldo_inicial ?? 0,
            'estado' => 'ABIERTA',
            'responsable_id' => Auth::id()
        ]);

        return response()->json(['success' => true]);
    }

    public function registrarMovimiento(Request $request)
    {
        $request->validate([
            'caja_chica_id' => 'required|exists:caja_chica,id',
            'tipo' => 'required|in:INGRESO,EGRESO',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required'
        ]);

        DB::transaction(function() use ($request) {
            $caja = CajaChica::lockForUpdate()->find($request->caja_chica_id);
            
            if($request->tipo == 'EGRESO' && $caja->saldo < $request->monto) {
                throw new \Exception('Saldo insuficiente en la caja chica');
            }

            CajaChicaMovimiento::create([
                'caja_chica_id' => $caja->id,
                'tipo' => $request->tipo,
                'monto' => $request->monto,
                'concepto' => $request->concepto,
                'usuario_id' => Auth::id()
            ]);

            if($request->tipo == 'INGRESO') {
                $caja->saldo += $request->monto;
            } else {
                $caja->saldo -= $request->monto;
            }
            $caja->save();
        });

        return response()->json(['success' => true]);
    }

    public function historial($id)
    {
        $movimientos = CajaChicaMovimiento::where('caja_chica_id', $id)
            ->with(['usuario', 'compra'])
            ->orderBy('created_at', 'desc')
            ->get();
            
        return response()->json($movimientos);
    }
}
