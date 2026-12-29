@extends('adminlte::page')

@php
    $titulo = $esVenta ? 'Ventas' : 'Compras';
    $entidadLabel = $esVenta ? 'Cliente' : 'Proveedor';
    $icono = $esVenta ? 'fa-file-invoice-dollar' : 'fa-shopping-cart';
    $color = $esVenta ? 'success' : 'warning';
    $rutaBase = $esVenta ? route('admin.finanzas.ventas') : route('admin.finanzas.compras');
@endphp

@section('title', $titulo . ' - Finanzas')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="mb-0"><i class="fas {{ $icono }}"></i> {{ $titulo }}</h1>
            <small class="text-muted">
                {{ $esVenta ? 'Facturas, boletas y tickets vigentes, tomados directamente de tus comprobantes.' : 'Facturas y boletas de compra vigentes, tomadas directamente de tus comprobantes.' }}
            </small>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.finanzas') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Resumen Financiero
            </a>
            <a href="{{ route('admin.finanzas.reportes') }}" class="btn btn-outline-info btn-sm">
                <i class="fas fa-chart-bar"></i> Reportes
            </a>
        </div>
    </div>
@stop

@section('content')
    <div class="row">
        <div class="col-md-4 col-6">
            <div class="small-box bg-{{ $color }}">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['total'], 2) }}</h3>
                    <p>Total {{ strtolower($titulo) }} del filtro</p>
                </div>
                <div class="icon"><i class="fas {{ $icono }}"></i></div>
            </div>
        </div>
        <div class="col-md-4 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ number_format($resumen['count']) }}</h3>
                    <p>Documentos</p>
                </div>
                <div class="icon"><i class="fas fa-file-alt"></i></div>
            </div>
        </div>
        <div class="col-md-4 col-12">
            <div class="small-box bg-secondary">
                <div class="inner">
                    <h3>S/ {{ number_format($resumen['promedio'], 2) }}</h3>
                    <p>Promedio por documento</p>
                </div>
                <div class="icon"><i class="fas fa-calculator"></i></div>
            </div>
        </div>
    </div>

    <div class="card card-outline card-primary shadow-sm">
        <div class="card-body py-2">
            <form action="{{ $rutaBase }}" method="GET" class="row align-items-end">
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Desde</label>
                    <input type="date" name="fecha_desde" id="fecha_desde" class="form-control form-control-sm" value="{{ $filtros['fecha_desde'] }}">
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Hasta</label>
                    <input type="date" name="fecha_fin" id="fecha_fin" class="form-control form-control-sm" value="{{ $filtros['fecha_fin'] }}">
                </div>
                <div class="col-lg-3 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Empresa</label>
                    <select name="empresa_id" id="empresa_id" class="form-control form-control-sm">
                        <option value="">Todas las empresas</option>
                        @foreach ($empresas as $emp)
                            <option value="{{ $emp->id }}" {{ (string) $filtros['empresa_id'] === (string) $emp->id ? 'selected' : '' }}>
                                {{ $emp->empresa }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2 col-md-3 col-sm-6 mb-2">
                    <label class="small text-muted mb-1">Tipo de documento</label>
                    <select name="tipo_documento_id" id="tipo_documento_id" class="form-control form-control-sm">
                        <option value="">Todos</option>
                        @foreach ($tipos as $id => $nombre)
                            <option value="{{ $id }}" {{ (string) $filtros['tipo_documento_id'] === (string) $id ? 'selected' : '' }}>
                                {{ $nombre }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3 col-md-12 mb-2">
                    <label class="small text-muted mb-1">Buscar</label>
                    <div class="input-group input-group-sm">
                        <input type="text" name="buscar" id="buscar" class="form-control" placeholder="Número o {{ strtolower($entidadLabel) }}" value="{{ $filtros['buscar'] }}">
                        <div class="input-group-append">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filtrar</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Listado de {{ strtolower($titulo) }}</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table id="tablaComprobantes" class="table table-sm table-striped table-hover w-100">
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Documento</th>
                            <th>Tipo</th>
                            <th>{{ $entidadLabel }}</th>
                            <th>Empresa</th>
                            <th>Condición</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css">
@stop

@section('js')
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(function () {
            $('#tablaComprobantes').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                ajax: {
                    url: @json($rutaBase),
                    type: 'GET',
                    data: function (d) {
                        d.fecha_desde = $('#fecha_desde').val();
                        d.fecha_fin = $('#fecha_fin').val();
                        d.empresa_id = $('#empresa_id').val();
                        d.tipo_documento_id = $('#tipo_documento_id').val();
                        d.buscar = $('#buscar').val();
                    }
                },
                columns: [
                    { data: 'fecha_de_emision', name: 'comprobantes.fecha_de_emision' },
                    { data: 'documento', name: 'documento', orderable: false },
                    { data: 'tipo_doc', name: 'tipo_doc', orderable: false },
                    { data: 'entidad', name: 'entidad', orderable: false },
                    { data: 'empresa_nombre', name: 'empresa_nombre', orderable: false },
                    { data: 'condicion_badge', name: 'condicion_badge', orderable: false },
                    { data: 'total_formateado', name: 'comprobantes.total_a_pagar', className: 'text-right' }
                ],
                order: [[0, 'desc']],
                pageLength: 15,
                lengthMenu: [10, 15, 25, 50, 100],
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json',
                    emptyTable: 'No hay {{ strtolower($titulo) }} en el rango seleccionado.',
                    zeroRecords: 'No se encontraron resultados.'
                }
            });
        });
    </script>
@stop
