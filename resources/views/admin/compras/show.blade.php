@extends('adminlte::page')
@section('title', 'Detalle de Compra')

@section('content_header')
    <h1>Detalle de Compra #{{ $compra->id }}</h1>
@stop

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Datos de la Compra
                @if ($compra->estado === 'BORRADOR')
                    <span class="badge badge-warning">BORRADOR</span>
                @elseif($compra->estado === 'FINALIZADO')
                    <span class="badge badge-success">FINALIZADO</span>
                @else
                    <span class="badge badge-danger">{{ $compra->estado }}</span>
                @endif
            </h3>
            <div class="card-tools">
                <a href="{{ route('admin.compras.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
                @if ($compra->estado === 'BORRADOR')
                    <button onclick="finalizarCompra({{ $compra->id }})" class="btn btn-success btn-sm">
                        <i class="fas fa-check"></i> Finalizar y Actualizar Stock
                    </button>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                    Proveedor
                    <address>
                        <strong>{{ $compra->proveedor->razon_social ?? 'Sin Proveedor Registrado' }}</strong><br>
                        RUC: {{ $compra->proveedor->ruc ?? '-' }}<br>
                        {{ $compra->proveedor->direccion ?? '' }}
                    </address>
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                    Documento
                    <address>
                        <strong>{{ $compra->tipo_doc }}</strong><br>
                        Serie: {{ $compra->serie_doc }}<br>
                        Número: {{ $compra->numero_doc }}<br>
                        Fecha: {{ $compra->fecha->format('d/m/Y') }}
                    </address>
                </div>
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                    <b>ID Compra: #{{ $compra->id }}</b><br>
                    <b>Registrado por:</b> {{ $compra->usuario->name ?? 'Sistema' }}<br>
                    <b>Observaciones:</b> {{ $compra->observaciones }}
                </div>
                <!-- /.col -->
            </div>

            <div class="row mt-4">
                <div class="col-12 table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Unidad</th>
                                <th>Cantidad</th>
                                <th>Precio Unitario</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($compra->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto->prod_nombre }}</td>
                                    <td>{{ $detalle->unidad->medida->medida_nombre ?? 'N/A' }}
                                        (x{{ $detalle->unidad->factor_conversion ?? 1 }})</td>
                                    <td>{{ number_format($detalle->cantidad, 2) }}</td>
                                    <td>{{ number_format($detalle->precio_unitario, 2) }}</td>
                                    <td>{{ number_format($detalle->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-right">Total:</th>
                                <th>S/ {{ number_format($compra->total, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        function finalizarCompra(id) {
            if (confirm('¿Está seguro de finalizar esta compra? Esto actualizara el stock y costos.')) {
                $.post("{{ url('admin/compras-insumos') }}/" + id + "/finalizar", {
                        _token: "{{ csrf_token() }}"
                    })
                    .done(function(res) {
                        if (res.success) {
                            toastr.success(res.message);
                            location.reload();
                        } else {
                            toastr.error(res.message);
                        }
                    })
                    .fail(function(err) {
                        toastr.error('Error al finalizar');
                    });
            }
        }
    </script>
@stop
