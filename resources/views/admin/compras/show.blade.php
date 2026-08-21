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

                    <dt class="col-sm-5">Observaciones</dt>
                    <dd class="col-sm-7">{{ $comprobante->observaciones ?? '—' }}</dd>
                </dl>
            </div>
        </div>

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
