<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Models\CategoriaFinanciera;
use App\Models\MovimientoFinanciero;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GastoRapidoController extends Controller
{
    protected $accounting;

    public function __construct(AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    public function create()
    {
        $empresas = Empresa::all();
        // Obtener categorías de egreso
        $categorias = CategoriaFinanciera::where('tipo', 'egreso')->get();
        
        return view('admin.gastos.rapido', compact('empresas', 'categorias'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'empresa_id' => 'required|exists:empresas,id',
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'fecha' => 'required|date',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:255',
            'tipo_gasto' => 'required|in:personal,servicios,otros'
        ]);

        DB::beginTransaction();
        try {
            // 0. Obtener Mapeo de la Categoría
            $categoria = CategoriaFinanciera::findOrFail($request->categoria_id);
            $cuentaContableId = $categoria->cont_cuenta_id ?? 18; // 63 default if not mapped

            // 1. Registrar Movimiento Financiero (Flujo de Caja)
            $mov = MovimientoFinanciero::create([
                'empresa_id' => $request->empresa_id,
                'fecha' => $request->fecha,
                'tipo' => 'egreso',
                'categoria_id' => $request->categoria_id,
                'concepto' => $request->concepto,
                'monto' => $request->monto,
                'estado_pago' => 'pagado', 
                'fecha_pago' => $request->fecha,
                'metodo_pago' => 'efectivo',
                'usuario_id' => Auth::id()
            ]);

            // 2. Registrar Asiento Contable Profesional (Ledger)
            // Ya no usamos lógica interna, usamos el $cuentaContableId mapeado
            $detalles = [
                [
                    'cuenta_id_directo' => $cuentaContableId, // Usamos un nuevo helper en service o pasamos id
                    'debe' => $request->monto,
                    'haber' => 0,
                    'nota' => $request->concepto
                ],
                [
                    'cuenta_codigo' => '10', // Salida de Caja
                    'debe' => 0,
                    'haber' => $request->monto,
                    'nota' => 'Pago de ' . $request->tipo_gasto
                ]
            ];

            // Note: I need to update createAsiento to support direct ID or handle it in details
            $this->accounting->createAsiento(
                $request->empresa_id,
                $request->fecha,
                "Gasto: " . $request->concepto,
                $detalles,
                'Gasto',
                $mov->id,
                null,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.reportes.consolidado')
                ->with('success', 'Gasto registrado correctamente y reflejado en el P&L.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar el gasto: ' . $e->getMessage())->withInput();
        }
    }
}
