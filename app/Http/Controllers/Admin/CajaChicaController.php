<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CajaChica;
use App\Models\CajaChicaMovimiento;
use App\Models\Empresa;
use App\Models\User;
use App\Support\ArchivoPrivado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CajaChicaController extends Controller
{
    public function index(Request $request)
    {
        $cajas = $this->queryCajas($request)->orderByDesc('id')->get();
        $empresas = Empresa::where('activo', 1)->get();
        $responsables = User::orderBy('name')->get(['id', 'name']);

        return view('admin.caja_chica.index', compact('cajas', 'empresas', 'responsables'));
    }

    private function queryCajas(Request $request)
    {
        $user = Auth::user();
        $query = CajaChica::with(['responsable', 'empresa']);

        if (! ($user && method_exists($user, 'hasRole') && $user->hasRole('admin'))) {
            $empresasUsuario = $user ? $user->almacenes()->pluck('empresa_id')->filter()->unique()->all() : [];
            $query->where(function ($q) use ($empresasUsuario, $user) {
                if (! empty($empresasUsuario)) {
                    $q->whereIn('empresa_id', $empresasUsuario);
                }
                if ($user) {
                    $q->orWhere('responsable_id', $user->id);
                }
            });
        }

        if ($request->filled('empresa_id')) {
            $query->where('empresa_id', $request->empresa_id);
        }
        if ($request->filled('responsable_id')) {
            $query->where('responsable_id', $request->responsable_id);
        }
        if ($request->filled('estado')) {
            $query->where('estado', strtoupper($request->estado));
        }

        return $query;
    }

    private function esAdmin(): bool
    {
        $user = Auth::user();

        return $user && method_exists($user, 'hasRole') && $user->hasRole('admin');
    }

    private function empresasPermitidas(): array
    {
        $user = Auth::user();
        if (! $user) {
            return [];
        }

        return $user->almacenes()->pluck('empresa_id')->filter()
            ->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    private function usuarioPuedeCaja(CajaChica $caja): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }
        if ($this->esAdmin()) {
            return true;
        }
        if ((int) $caja->responsable_id === (int) $user->id) {
            return true;
        }

        return in_array((int) $caja->empresa_id, $this->empresasPermitidas(), true);
    }

    public function cerrar(Request $request, $id)
    {
        $request->validate([
            'saldo_fisico' => 'nullable|numeric|min:0',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $caja = CajaChica::findOrFail($id);
        if (! $this->usuarioPuedeCaja($caja)) {
            abort(403, 'No tiene acceso a esta caja chica.');
        }

        try {
            DB::transaction(function () use ($request, $id) {
                $caja = CajaChica::lockForUpdate()->findOrFail($id);
                if (strtoupper((string) $caja->estado) !== 'ABIERTA') {
                    throw new \Exception('La caja chica ya está cerrada.');
                }

                $saldoSistema = (float) $caja->saldo;
                $saldoFinal = $request->filled('saldo_fisico') ? (float) $request->saldo_fisico : $saldoSistema;
                $diferencia = round($saldoFinal - $saldoSistema, 2);

                if (abs($diferencia) >= 0.01) {
                    CajaChicaMovimiento::create([
                        'caja_chica_id' => $caja->id,
                        'tipo' => $diferencia > 0 ? 'INGRESO' : 'EGRESO',
                        'monto' => abs($diferencia),
                        'concepto' => 'Ajuste por arqueo de cierre',
                        'usuario_id' => Auth::id(),
                    ]);
                    $caja->saldo = $saldoFinal;
                }

                $caja->estado = 'CERRADA';
                $caja->fecha_cierre = now();
                $caja->cerrada_por = Auth::id();
                $caja->saldo_final = $saldoFinal;
                $caja->diferencia_arqueo = $diferencia;
                $caja->observaciones_cierre = $request->observaciones;
                $caja->save();
            });

            return response()->json(['success' => true, 'message' => 'Caja chica cerrada correctamente.']);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function reabrir($id)
    {
        $caja = CajaChica::findOrFail($id);
        if (! $this->usuarioPuedeCaja($caja)) {
            abort(403, 'No tiene acceso a esta caja chica.');
        }
        if (strtoupper((string) $caja->estado) !== 'CERRADA') {
            return response()->json(['success' => false, 'message' => 'La caja chica no está cerrada.'], 422);
        }

        $caja->update([
            'estado' => 'ABIERTA',
            'fecha_cierre' => null,
            'cerrada_por' => null,
            'saldo_final' => null,
            'diferencia_arqueo' => 0,
            'observaciones_cierre' => null,
        ]);

        return response()->json(['success' => true, 'message' => 'Caja chica reabierta correctamente.']);
    }

    public function reporte(Request $request)
    {
        $cajas = $this->queryCajas($request)->orderBy('nombre')->get();
        $empresas = Empresa::where('activo', 1)->get();
        $responsables = User::orderBy('name')->get(['id', 'name']);

        $queryMov = CajaChicaMovimiento::with(['usuario', 'comprobante'])
            ->whereIn('caja_chica_id', $cajas->pluck('id'));

        if ($request->filled('fecha_inicio')) {
            $queryMov->whereDate('created_at', '>=', $request->fecha_inicio);
        }
        if ($request->filled('fecha_fin')) {
            $queryMov->whereDate('created_at', '<=', $request->fecha_fin);
        }

        $movimientos = $queryMov->orderBy('created_at')->get();

        return view('admin.caja_chica.reporte', compact('cajas', 'movimientos', 'empresas', 'responsables'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'empresa_id' => 'required|integer|exists:empresas,id',
            'nombre' => 'required|string|max:255',
            'saldo_inicial' => 'nullable|numeric|min:0',
        ]);

        if (! $this->esAdmin() && ! in_array((int) $request->empresa_id, $this->empresasPermitidas(), true)) {
            abort(403, 'No tiene acceso a la empresa seleccionada.');
        }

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

        $caja = CajaChica::findOrFail($request->caja_chica_id);
        if (! $this->usuarioPuedeCaja($caja)) {
            abort(403, 'No tiene acceso a esta caja chica.');
        }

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
                    $evidenciaPath = $request->file('evidencia')->store('caja_chica/evidencias', 'local');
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
                Storage::disk('local')->delete($evidenciaPath);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function historial($id)
    {
        $caja = CajaChica::findOrFail($id);
        if (! $this->usuarioPuedeCaja($caja)) {
            abort(403, 'No tiene acceso a esta caja chica.');
        }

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
                    'evidencia_url' => $mov->evidencia ? route('admin.caja_chica.evidencia', $mov->id) : null,
                    'comprobante_id' => $mov->comprobante_id,
                    'comprobante_url' => $mov->comprobante_id ? route('admin.compras.show', $mov->comprobante_id) : null,
                ];
            });

        return response()->json($movimientos);
    }

    public function evidencia($id)
    {
        $movimiento = CajaChicaMovimiento::with('caja')->findOrFail($id);
        if (! $movimiento->caja || ! $this->usuarioPuedeCaja($movimiento->caja)) {
            abort(403, 'No tiene acceso a esta caja chica.');
        }

        $path = ArchivoPrivado::normalizar($movimiento->evidencia);
        if (! ArchivoPrivado::esRutaSegura($path) || ! str_starts_with($path, 'caja_chica/evidencias/')) {
            abort(404);
        }

        return ArchivoPrivado::respuesta($path);
    }
}
