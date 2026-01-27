@extends('adminlte::page')

@section('title', 'Stock Consolidado')

@section('content_header')
    <h1>Stock Consolidado por Almacén</h1>
@stop

@section('plugins.Datatables', true)

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Resumen General de Existencias</h3>
            <div class="card-tools">
                <button type="button" class="btn btn-tool" data-card-widget="maximize">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table id="tablaStock" class="table table-bordered table-striped table-hover mb-0">
                    <thead class="bg-dark">
                        <tr>
                            <th>Código</th>
                            <th>Producto</th>
                            @foreach ($almacenes as $alm)
                                <th class="text-center">{{ $alm->alm_nombre }}</th>
                            @endforeach
                            <th class="text-center bg-info">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($productos as $p)
                            <tr>
                                <td><small class="text-muted">{{ $p['codigo'] }}</small></td>
                                <td>{{ $p['nombre'] }}</td>
                                @php $totalRow = 0; @endphp
                                @foreach ($almacenes as $alm)
                                    @php
                                        $stock = $p['stocks'][$alm->alm_id] ?? 0;
                                        $totalRow += $stock;
                                    @endphp
                                    <td class="text-center {{ $stock <= 0 ? 'text-danger' : '' }}">
                                        {{ number_format($stock, 2) }}
                                    </td>
                                @endforeach
                                <td class="text-center font-weight-bold bg-light">
                                    {{ number_format($totalRow, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('#tablaStock').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                pageLength: 50,
                dom: 'Bfrtip',
                buttons: ['copy', 'csv', 'excel', 'pdf', 'print']
            });
        });
    </script>
@stop
