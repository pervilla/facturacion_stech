@extends('adminlte::page')

@section('title', 'Orden de Servicio')

@section('content_header')
    <h1>Orden {{ $orden->numero_orden }} - {{ $orden->unidadServicio->nombre }}</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Detalles de Consumo</h3>
                @if($orden->estado === 'abierta')
                <div class="card-tools">
                    <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalAgregarItem">
                        <i class="fas fa-plus"></i> Agregar Item
                    </button>
                </div>
                @endif
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Unit.</th>
                            <th>Subtotal</th>
                            <th>Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orden->detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->producto->prod_nombre }}</td>
                            <td>{{ $detalle->cantidad }}</td>
                            <td>S/ {{ number_format($detalle->precio_unitario, 2) }}</td>
                            <td>S/ {{ number_format($detalle->subtotal, 2) }}</td>
                            <td>{{ $detalle->observaciones }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total:</th>
                            <th>S/ {{ number_format($orden->total, 2) }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Información de la Orden</h3>
            </div>
            <div class="card-body">
                <p><strong>Estado:</strong> 
                    <span class="badge badge-{{ $orden->estado === 'abierta' ? 'success' : 'warning' }}">
                        {{ ucfirst($orden->estado) }}
                    </span>
                </p>
                <p><strong>Unidad:</strong> {{ $orden->unidadServicio->nombre }}</p>
                <p><strong>Cliente:</strong> {{ $orden->cliente->razon_social ?? 'Sin cliente' }}</p>
                <p><strong>Apertura:</strong> {{ $orden->fecha_apertura->format('d/m/Y H:i') }}</p>
                @if($orden->fecha_cierre)
                <p><strong>Cierre:</strong> {{ $orden->fecha_cierre->format('d/m/Y H:i') }}</p>
                @endif
                
                @if($orden->estado === 'abierta')
                <div class="mt-3">
                    <button class="btn btn-warning btn-block" onclick="cerrarOrden()">
                        <i class="fas fa-stop"></i> Cerrar Orden
                    </button>
                </div>
                @endif
                
                @if($orden->estado === 'cerrada')
                <div class="mt-3">
                    <button class="btn btn-success btn-block" data-toggle="modal" data-target="#modalFacturar">
                        <i class="fas fa-file-invoice"></i> Facturar
                    </button>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Modal Agregar Item -->
<div class="modal fade" id="modalAgregarItem" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Agregar Item</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formAgregarItem">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Producto</label>
                        <select name="producto_id" class="form-control" required>
                            <option value="">Seleccionar producto</option>
                            @foreach($productos as $producto)
                            <option value="{{ $producto->prod_id }}">{{ $producto->prod_nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad</label>
                        <input type="number" name="cantidad" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Precio Unitario</label>
                        <input type="number" name="precio_unitario" class="form-control" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Observaciones</label>
                        <textarea name="observaciones" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Agregar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Facturar -->
<div class="modal fade" id="modalFacturar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Facturar Orden</h4>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <form id="formFacturar">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Tipo de Documento</label>
                        <select name="tipo_documento" class="form-control" required>
                            <option value="3">Boleta</option>
                            <option value="1">Factura</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cliente</label>
                        <div class="btn-group w-100" role="group">
                            <div class="input-group-prepend">
                                <div class="input-group-text">
                                    <i class="fa fa-user"></i>
                                </div>
                            </div>
                            <select id="cliente_facturar" name="cliente_id" class="form-control"
                                data-placeholder="Razón Social / Nombres">
                                <option value="">Seleccionar cliente</option>
                            </select>
                            <div class="input-group-append">
                                <button type="button" class="btn btn-default bg-gradient-info" data-toggle="modal"
                                    data-target="#modalClienteFacturar">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Facturar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@stop

@include('admin.modals.entidad_comercial_m', [
    'modalId' => 'modalClienteFacturar',
    'formId' => 'entidadFormFacturar',
    'submitButtonId' => 'guardarEntidadFacturar',
    'searchButtonId' => 'importarFacturar',
    'title' => 'Nuevo Cliente',
    'focusEsCliente' => true,
    'showEsProveedor' => false
])

@section('plugins.Select2', true)
@section('js')
<script>
const entidadesFacturarConfig = {
    routes: {
        getdata: "{{ route('admin.entidades.getdata', '') }}",
        store: "{{ route('admin.entidades.store') }}",
        getsunat: "{{ route('admin.entidades.getsunat') }}",
        select2: "{{ route('admin.entidades.select2') }}"
    },
    csrfToken: "{{ csrf_token() }}"
};
</script>
<script src="{{ asset('js/admin/entidades-pos.js') }}"></script>
<script>
$('#formAgregarItem').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: `/admin/hospitality/ordenes/{{ $orden->id }}/items`,
        method: 'POST',
        data: $(this).serialize(),
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            $('#modalAgregarItem').modal('hide');
            location.reload();
        },
        error: function(xhr) {
            alert('Error: ' + xhr.responseJSON.error);
        }
    });
});

function cerrarOrden() {
    if (confirm('¿Está seguro de cerrar esta orden?')) {
        $.ajax({
            url: `/admin/hospitality/ordenes/{{ $orden->id }}/cerrar`,
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
                location.reload();
            },
            error: function(xhr) {
                alert('Error: ' + xhr.responseJSON.error);
            }
        });
    }
}

$('#formFacturar').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: `/admin/hospitality/ordenes/{{ $orden->id }}/facturar`,
        method: 'POST',
        data: $(this).serialize(),
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            $('#modalFacturar').modal('hide');
            location.reload();
        },
        error: function(xhr) {
            alert('Error: ' + xhr.responseJSON.error);
        }
    });
});

$('#cliente_facturar').select2({
    theme: "bootstrap4",
    width: '100%',
    placeholder: 'Buscar cliente...',
    ajax: {
        url: "{{ route('admin.entidades.select2') }}",
        type: 'POST',
        data: function(params) {
            return {
                q: params.term,
                entity_type: 'cliente'
            };
        },
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        processResults: function(response) {
            return {
                results: response.results.map(item => ({
                    id: item.id,
                    text: item.text
                }))
            };
        }
    }
});
    $('#tipo_documento').change(function() {
        const tdoc = $(this).val();
        const newOption = new Option(tdoc != 1 ? 'CLIENTES VARIOS' : 'Seleccione', tdoc != 1 ? 1 : '', false, false);
        $('#cliente').empty().append(newOption).trigger('change');
        $('#serie').val($(this).find(':selected').data('serie'));
        $.post("{{ url('admin/series/selecMaximoNumero') }}", {
                tipo_documento_id: tdoc
            },
            rpta => $('#numero').val(rpta)
        );
    });
</script>
@stop