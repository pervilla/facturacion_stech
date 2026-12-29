@extends('adminlte::page')
@section('title', 'Detalle de Compra')

@section('content_header')
    <div class="d-flex justify-content-between">
        <h1>Compra {{ $comprobante->serie }}-{{ $comprobante->numero }}</h1>
        <div>
            <a href="{{ route('admin.compras.index') }}" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Volver
            </a>
            <a href="{{ url('admin/ticket/printpdf/' . $comprobante->id) }}" target="_blank" class="btn btn-default btn-sm">
                <i class="fas fa-file-pdf"></i> PDF
            </a>
        </div>
    </div>
@stop

@section('content')
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Datos generales</h3></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-5">Almacen</dt>
                    <dd class="col-sm-7">{{ $comprobante->almacen->alm_nombre ?? '—' }}</dd>

                    <dt class="col-sm-5">Origen</dt>
                    <dd class="col-sm-7">{!! $comprobante->origenBadge() !!}</dd>

                    <dt class="col-sm-5">Proveedor</dt>
                    <dd class="col-sm-7">{{ $comprobante->entidadComercial->razon_social ?? '—' }}</dd>

                    <dt class="col-sm-5">RUC</dt>
                    <dd class="col-sm-7">{{ $comprobante->entidadComercial->ruc ?? '—' }}</dd>

                    <dt class="col-sm-5">Fecha</dt>
                    <dd class="col-sm-7">{{ \Carbon\Carbon::parse($comprobante->fecha_de_emision)->format('d/m/Y') }}</dd>

                    <dt class="col-sm-5">Condición</dt>
                    <dd class="col-sm-7">
                        <span class="badge badge-{{ $comprobante->esAlCredito() ? 'warning' : 'success' }}">
                            {{ $comprobante->esAlCredito() ? 'Crédito' : 'Contado' }}
                        </span>
                    </dd>

                    @if ($comprobante->esAlCredito())
                        <dt class="col-sm-5">Vencimiento</dt>
                        <dd class="col-sm-7">{{ $comprobante->fecha_de_vencimiento ? $comprobante->fecha_de_vencimiento->format('d/m/Y') : '—' }}</dd>
                    @endif

                    <dt class="col-sm-5">Observaciones</dt>
                    <dd class="col-sm-7">{{ $comprobante->observaciones ?? '—' }}</dd>

                    @if ($comprobante->notas)
                        <dt class="col-sm-5">Notas</dt>
                        <dd class="col-sm-7">{!! nl2br(e($comprobante->notas)) !!}</dd>
                    @endif
                </dl>
            </div>
        </div>

        @if ($comprobante->soporte_compra || $comprobante->evidencia_compra)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Soporte / Evidencia</h3></div>
            <div class="card-body">
                @if ($comprobante->soporte_compra)
                    @php $soporteUrl = route('admin.compras.archivo', ['id' => $comprobante->id, 'tipo' => 'soporte']); @endphp
                    <div class="mb-2">
                        <div class="small text-muted mb-1">Comprobante / boleta</div>
                        @if (preg_match('/\.(jpg|jpeg|png|webp)$/i', $comprobante->soporte_compra))
                            <a href="{{ $soporteUrl }}" target="_blank">
                                <img src="{{ $soporteUrl }}" alt="Soporte" class="img-fluid img-thumbnail" style="max-height:180px;">
                            </a>
                        @else
                            <a href="{{ $soporteUrl }}" target="_blank" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-file-pdf"></i> Ver soporte
                            </a>
                        @endif
                    </div>
                @endif
                @if ($comprobante->evidencia_compra)
                    @php $evidenciaUrl = route('admin.compras.archivo', ['id' => $comprobante->id, 'tipo' => 'evidencia']); @endphp
                    <div>
                        <div class="small text-muted mb-1">Evidencia de la compra</div>
                        <a href="{{ $evidenciaUrl }}" target="_blank">
                            <img src="{{ $evidenciaUrl }}" alt="Evidencia" class="img-fluid img-thumbnail" style="max-height:180px;">
                        </a>
                    </div>
                @endif
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header"><h3 class="card-title">Totales</h3></div>
            <div class="card-body">
                <table class="table table-sm">
                    <tr><td>Total Gravada</td><td class="text-right">S/ {{ number_format($comprobante->total_gravada ?? 0, 2) }}</td></tr>
                    <tr><td>IGV</td><td class="text-right">S/ {{ number_format($comprobante->total_igv ?? 0, 2) }}</td></tr>
                    <tr class="font-weight-bold"><td>TOTAL</td><td class="text-right">S/ {{ number_format($comprobante->total_a_pagar ?? 0, 2) }}</td></tr>
                </table>
            </div>
        </div>

        @if ($esInformal && ! $comprobante->anulado && ! $comprobante->eliminado)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Caja chica</h3></div>
            <div class="card-body">
                @if ($cajaMovimiento)
                    <div class="alert alert-info mb-0">
                        <i class="fas fa-check-circle"></i>
                        Descontado de caja chica: <strong>S/ {{ number_format($cajaMovimiento->monto, 2) }}</strong>
                        @if ($cajaUsada) ({{ $cajaUsada->nombre }}) @endif
                    </div>
                @elseif ($cajasChica->isEmpty())
                    <p class="text-muted mb-0">No hay cajas chicas abiertas para esta empresa. Abre una caja chica para poder descontar esta compra.</p>
                @else
                    <p class="small text-muted">Esta compra no se descontó de caja chica. Puedes registrarlo ahora sin anular la compra:</p>
                    <form method="POST" action="{{ route('admin.compras.descontar-caja', $comprobante->id) }}">
                        @csrf
                        <div class="form-group">
                            <label for="caja_chica_id">Caja chica</label>
                            <select name="caja_chica_id" id="caja_chica_id" class="form-control" required>
                                @foreach ($cajasChica as $caja)
                                    @php $sinSaldo = ((float) $caja->saldo + 0.0001) < (float) $comprobante->total_a_pagar; @endphp
                                    <option value="{{ $caja->id }}" {{ $sinSaldo ? 'disabled' : '' }}>
                                        {{ $caja->nombre }} — Saldo S/ {{ number_format($caja->saldo, 2) }}{{ $sinSaldo ? ' (saldo insuficiente)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        @if ($errors->any())
                            <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
                        @endif
                        <button type="submit" class="btn btn-warning btn-sm"
                            onclick="return confirm('¿Descontar S/ {{ number_format($comprobante->total_a_pagar, 2) }} de la caja chica seleccionada?');">
                            <i class="fas fa-coins"></i> Descontar de caja chica
                        </button>
                    </form>
                @endif
            </div>
        </div>
        @endif
    </div>

    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Productos ({{ $comprobante->items->count() }})</h3></div>
            <div class="card-body table-responsive p-0">
                <table class="table table-sm table-striped">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Unidad</th>
                            <th class="text-right">Cantidad</th>
                            <th class="text-right">P. Unitario</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($comprobante->items as $item)
                        <tr>
                            <td>{{ optional($item->producto)->prod_nombre ?? '—' }}</td>
                            <td>{{ optional(optional($item->unidad)->medida)->medida_nombre ?? 'UND' }}</td>
                            <td class="text-right">{{ number_format($item->cantidad, 2) }}</td>
                            <td class="text-right">S/ {{ number_format($item->precio_base, 2) }}</td>
                            <td class="text-right">S/ {{ number_format($item->total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@stop
