<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use App\Models\Empresa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CajaChicaController extends Controller
{
    public function index()
    {
        $cajas = CajaChica::with(['responsable', 'empresa'])
            ->orderByDesc('id')
            ->get();
        $empresas = Empresa::where('activo', 1)->get();

        return view('admin.caja_chica.index', compact('cajas', 'empresas'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'empresa_id' => 'required|integer|exists:empresas,id',
            'nombre' => 'required|string|max:255',
            'saldo_inicial' => 'nullable|numeric|min:0',
        ]);

        $caja = CajaChica::create([
            'empresa_id' => $request->empresa_id,
            'nombre' => trim($request->nombre),
            'saldo' => $request->saldo_inicial ?? 0,
            'estado' => 'ABIERTA',
            'responsable_id' => Auth::id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Caja chica creada correctamente.',
            'caja' => $caja,
        ]);
    }

    public function registrarMovimiento(Request $request)
    {
        $request->validate([
            'caja_chica_id' => 'required|exists:caja_chica,id',
            'tipo' => 'required|in:INGRESO,EGRESO',
            'monto' => 'required|numeric|min:0.01',
            'concepto' => 'required|string|max:255',
            'evidencia' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $evidenciaPath = null;

        try {
            DB::transaction(function () use ($request, &$evidenciaPath) {
                $caja = CajaChica::lockForUpdate()->findOrFail($request->caja_chica_id);

                if (strtoupper((string) $caja->estado) !== 'ABIERTA') {
                    throw new \Exception('La caja chica esta cerrada.');
                }

                if ($request->tipo === 'EGRESO' && ((float) $caja->saldo + 0.0001) < (float) $request->monto) {
                    throw new \Exception('Saldo insuficiente en la caja chica.');
                }

                if ($request->hasFile('evidencia')) {
                    $evidenciaPath = $request->file('evidencia')->store('caja_chica/evidencias', 'public');
                }

                CajaChicaMovimiento::create([
                    'caja_chica_id' => $caja->id,
                    'tipo' => $request->tipo,
                    'monto' => $request->monto,
                    'concepto' => $request->concepto,
                    'evidencia' => $evidenciaPath,
                    'usuario_id' => Auth::id(),
                ]);

                if ($request->tipo === 'INGRESO') {
                    $caja->saldo = (float) $caja->saldo + (float) $request->monto;
                } else {
                    $caja->saldo = (float) $caja->saldo - (float) $request->monto;
                }
                $caja->save();
            });

            return response()->json(['success' => true, 'message' => 'Movimiento registrado correctamente.']);
        } catch (\Exception $e) {
            if ($evidenciaPath) {
                Storage::disk('public')->delete($evidenciaPath);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function historial($id)
    {
        $movimientos = CajaChicaMovimiento::where('caja_chica_id', $id)
            ->with(['usuario', 'compra', 'comprobante'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($mov) {
                return [
                    'id' => $mov->id,
                    'tipo' => $mov->tipo,
                    'monto' => (float) $mov->monto,
                    'concepto' => $mov->concepto,
                    'fecha' => $mov->created_at ? $mov->created_at->format('d/m/Y H:i') : '',
                    'usuario' => $mov->usuario->name ?? '—',
                    'evidencia_url' => $mov->evidencia ? asset('storage/' . $mov->evidencia) : null,
                    'comprobante_id' => $mov->comprobante_id,
                    'comprobante_url' => $mov->comprobante_id ? route('admin.compras.show', $mov->comprobante_id) : null,
                ];
            });

        return response()->json($movimientos);
    }
}
