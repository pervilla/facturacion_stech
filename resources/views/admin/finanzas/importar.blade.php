@extends('adminlte::page')

@section('title', 'Importar Comprobantes')

@section('content_header')
    <h1>Importar Comprobantes a Finanzas</h1>
@stop

@section('content')
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Importar Ventas y Compras</h3>
            </div>
            <div class="card-body">
                <p>Importa automáticamente las ventas y compras desde los comprobantes al módulo de finanzas.</p>
                
                <form id="formImportar">
                    <div class="form-group">
                        <label>Fecha Desde</label>
                        <input type="date" name="fecha_desde" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha Hasta</label>
                        <input type="date" name="fecha_hasta" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-download"></i> Importar Comprobantes
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Información</h3>
            </div>
            <div class="card-body">
                <h5>¿Qué se importa?</h5>
                <ul>
                    <li><strong>Ventas:</strong> Facturas (01), Boletas (03), Tickets (100)</li>
                    <li><strong>Compras:</strong> Facturas Compra (103), Boletas Compra (104)</li>
                </ul>
                
                <h5>Categorías asignadas:</h5>
                <ul>
                    <li><strong>Ventas:</strong> Categoría "Ingresos" → "Venta de productos/servicios"</li>
                    <li><strong>Compras:</strong> Categoría "Egresos" → "Compra de mercadería"</li>
                </ul>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    Solo se importarán comprobantes que no estén ya registrados en finanzas.
                </div>
            </div>
        </div>
    </div>
</div>
@stop

@section('js')
<script>
$('#formImportar').on('submit', function(e) {
    e.preventDefault();
    
    const btn = $(this).find('button[type="submit"]');
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Importando...');
    
    $.ajax({
        url: "{{ route('admin.finanzas.importar-comprobantes') }}",
        method: 'POST',
        data: $(this).serialize(),
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        },
        success: function(response) {
            alert(response.message);
            $('#formImportar')[0].reset();
        },
        error: function(xhr) {
            alert('Error: ' + (xhr.responseJSON?.message || 'Error desconocido'));
        },
        complete: function() {
            btn.prop('disabled', false).html('<i class="fas fa-download"></i> Importar Comprobantes');
        }
    });
});
</script>
@stop