<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CategoriaFinanciera;
use App\Models\Comprobante;
use App\Models\MovimientoFinanciero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanzasImportController extends Controller
{
    public function importarComprobantes(Request $request)
    {
        $request->validate([
            'fecha_desde' => 'required|date',
            'fecha_hasta' => 'required|date|after_or_equal:fecha_desde',
            'empresa_id' => 'nullable|integer|exists:empresas,id',
        ]);

        $categoriaIngreso = CategoriaFinanciera::where('tipo', 'ingreso')
            ->where('activo', 1)
            ->orderByRaw("CASE WHEN nombre LIKE '%Venta%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();
        $categoriaEgreso = CategoriaFinanciera::where('tipo', 'egreso')
            ->where('activo', 1)
            ->orderByRaw("CASE WHEN nombre LIKE '%Compra%' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        if (! $categoriaIngreso || ! $categoriaEgreso) {
            return response()->json([
                'success' => false,
                'message' => 'Faltan categorías financieras activas de ingreso/egreso. Créelas antes de importar.',
            ], 422);
        }

        $comprobantes = Comprobante::whereBetween('fecha_de_emision', [
            $request->fecha_desde,
            $request->fecha_hasta,
        ])
            ->when($request->filled('empresa_id'), fn ($q) => $q->where('empresa_id', $request->empresa_id))
            ->whereIn('tipo_documento_id', [1, 3, 100, 102, 103, 104])
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('movimientos_financieros')
                    ->whereColumn('movimientos_financieros.comprobante_id', 'comprobantes.id');
            })
            ->orderBy('fecha_de_emision')
            ->orderBy('id')
            ->get();

        $importados = 0;

        DB::beginTransaction();
        try {
            foreach ($comprobantes as $comprobante) {
                $tipoDoc = (int) $comprobante->tipo_documento_id;
                $esVenta = in_array($tipoDoc, [1, 3, 100], true);
                $esCompra = in_array($tipoDoc, [102, 103, 104], true);

                if (! $esVenta && ! $esCompra) {
                    continue;
                }

                $anulado = (bool) $comprobante->anulado;
                $numero = trim(($comprobante->serie ?? '').'-'.($comprobante->numero ?? ''));

                MovimientoFinanciero::create([
                    'empresa_id' => $comprobante->empresa_id,
                    'fecha' => $comprobante->fecha_de_emision,
                    'tipo' => $esVenta ? 'ingreso' : 'egreso',
                    'categoria_id' => $esVenta ? $categoriaIngreso->id : $categoriaEgreso->id,
                    'subcategoria_id' => null,
                    'concepto' => ($esVenta ? 'Venta ' : 'Compra ').$numero,
                    'monto' => $comprobante->total_a_pagar,
                    'numero_documento' => $numero,
                    'cliente_id' => $esVenta ? $comprobante->cliente_id : null,
                    'proveedor_id' => $esCompra ? $comprobante->cliente_id : null,
                    'comprobante_id' => $comprobante->id,
                    'estado_pago' => $anulado ? 'anulado' : 'pagado',
                    'fecha_pago' => $anulado ? null : $comprobante->fecha_de_emision,
                    'usuario_id' => auth()->id(),
                ]);

                $importados++;
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Error al importar movimientos: '.$e->getMessage(),
            ], 500);
        }

        return response()->json([
            'success' => true,
            'importados' => $importados,
            'message' => "Se importaron {$importados} movimientos financieros.",
        ]);
    }
}
