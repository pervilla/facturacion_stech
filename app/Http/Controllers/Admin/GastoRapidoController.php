<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\ContCuenta;
use App\Models\Empresa;
use App\Models\MovimientoFinanciero;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GastoRapidoController extends Controller
{
    protected $accounting;

    public function __construct(AccountingService $accounting)
    {
        $this->accounting = $accounting;
    }

    public function create()
    {
        $empresas = Empresa::where('activo', 1)->orderBy('id')->get();
        $categorias = CategoriaFinanciera::where('tipo', 'egreso')->where('activo', 1)->orderBy('orden')->get();

        return view('admin.gastos.rapido', compact('empresas', 'categorias'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'empresa_id' => 'required|exists:empresas,id',
            'categoria_id' => 'required|exists:categorias_financieras,id',
            'fecha' => 'required|date',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:255',
            'tipo_gasto' => 'required|in:personal,servicios,otros',
        ], [
            'monto.min' => 'El monto debe ser mayor a cero.',
        ]);

        $categoria = CategoriaFinanciera::where('id', $data['categoria_id'])
            ->where('tipo', 'egreso')
            ->where('activo', 1)
            ->first();

        if (! $categoria) {
            throw ValidationException::withMessages([
                'categoria_id' => 'La categoría seleccionada no es una categoría de egreso activa.',
            ]);
        }

        DB::beginTransaction();
        try {
            $cuentaGasto = $this->resolverCuentaGasto($categoria, $data['tipo_gasto']);
            $cuentaCaja = ContCuenta::where('codigo', '10')->value('id');

            if (! $cuentaGasto || ! $cuentaCaja) {
                throw new \RuntimeException('Faltan cuentas contables configuradas (10 / 62 / 63).');
            }

            $mov = MovimientoFinanciero::create([
                'empresa_id' => $data['empresa_id'],
                'fecha' => $data['fecha'],
                'tipo' => 'egreso',
                'categoria_id' => $categoria->id,
                'concepto' => $data['concepto'],
                'monto' => $data['monto'],
                'estado_pago' => 'pagado',
                'fecha_pago' => $data['fecha'],
                'metodo_pago' => 'efectivo',
                'usuario_id' => Auth::id(),
            ]);

            $this->accounting->createAsiento(
                $data['empresa_id'],
                $data['fecha'],
                'Gasto: '.$data['concepto'],
                [
                    ['cuenta_id_directo' => $cuentaGasto, 'debe' => $data['monto'], 'haber' => 0, 'nota' => $data['concepto']],
                    ['cuenta_id_directo' => $cuentaCaja, 'debe' => 0, 'haber' => $data['monto'], 'nota' => 'Pago de '.$data['tipo_gasto']],
                ],
                'Finanzas',
                $mov->id,
                null,
                Auth::id()
            );

            DB::commit();

            return redirect()->route('admin.finanzas')
                ->with('success', 'Gasto registrado correctamente y reflejado en el estado de resultados.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return back()->with('error', 'Error al registrar el gasto: '.$e->getMessage())->withInput();
        }
    }

    private function resolverCuentaGasto(CategoriaFinanciera $categoria, string $tipoGasto): ?int
    {
        if ($categoria->cont_cuenta_id) {
            return (int) $categoria->cont_cuenta_id;
        }

        $codigo = match ($tipoGasto) {
            'personal' => '62',
            default => '63',
        };

        $id = ContCuenta::where('codigo', $codigo)->value('id');

        return $id ? (int) $id : null;
    }
}
