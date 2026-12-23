@extends('adminlte::page')
@section('title', 'Compras')
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>COMPRAS</h1>
        <div class="d-flex align-items-center">
            <span class="mr-2">Almacen:</span>
            <select id="almSelect" class="form-control form-control-sm" style="width:220px;">
                @foreach ($almacenes as $alm)
                    <option value="{{ $alm->alm_id }}" {{ $alm->alm_id == $almActual ? 'selected' : '' }}>
                        {{ $alm->alm_nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
@stop

@section('content')
<div class="row mb-3" id="statsRow">
    <div class="col-md-3">
        <div class="info-box">
            <span class="info-box-icon bg-primary"><i class="fas fa-file-invoice"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Comprobantes</span>
                <span class="info-box-number" id="statsCount">0</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="fas fa-dollar-sign"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total</span>
                <span class="info-box-number" id="statsTotal">S/ 0.00</span>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="info-box">
            <span class="info-box-icon bg-secondary"><i class="fas fa-tags"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Origen</span>
                <span class="info-box-number">
                    <span class="badge badge-info mr-1" id="statsSunat">SUNAT 0</span>
                    <span class="badge badge-success mr-1" id="statsInformal">INFORMAL 0</span>
                    <span class="badge badge-warning mr-1" id="statsTraslado">TRASLADO 0</span>
                    <span class="badge badge-secondary" id="statsManual">MANUAL 0</span>
                </span>
            </div>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <a href="{{ route('admin.compras.rapida') }}" class="btn btn-success">
            <i class="fas fa-basket-shopping"></i> Compra Rapida (Mercado)
        </a>
        <a href="{{ route('admin.compras.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Nueva Compra Manual
        </a>
        <a href="{{ route('admin.compras.sunat.importar') }}" class="btn btn-info">
            <i class="fas fa-cloud-download-alt"></i> Importar SUNAT
        </a>
        <a href="{{ route('admin.compras.traslado.create') }}" class="btn btn-warning">
            <i class="fas fa-exchange-alt"></i> Traslado
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div class="row w-100">
            <div class="col-md-4">
                <select id="filtroProveedor" class="form-control form-control-sm select2-proveedor">
                    <option value="">Todos los proveedores</option>
                </select>
            </div>
            <div class="col-md-3">
                <select id="filtroOrigen" class="form-control form-control-sm">
                    <option value="">Todos los origenes</option>
                    <option value="FORMAL">Formales (SUNAT / Manual)</option>
                    <option value="INFORMAL">Informales (Mercado)</option>
                </select>
            </div>
            <div class="col-md-5">
                @php
                    $config = [
                        'timePicker' => false,
                        'startDate' => "js:moment().format('01/MM/YYYY')",
                        'endDate' => 'js:moment()',
                        'locale' => ['format' => 'DD/MM/YYYY', 'applyLabel' => 'Aplicar', 'cancelLabel' => 'Cancelar', 'fromLabel' => 'De', 'toLabel' => 'A', 'daysOfWeek' => ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'], 'monthNames' => ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'], 'firstDay' => 1],
                                    ];
                @endphp
                <x-adminlte-date-range name="drCustomRanges" :config="$config">
                    <x-slot name="appendSlot">
                        <x-adminlte-button id="btnFiltrar" theme="primary" label="Filtrar" icon="fa fa-search"/>
                    </x-slot>
                </x-adminlte-date-range>
            </div>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table id="tablaCompras" class="table table-bordered table-hover">
            <thead>
                <tr>
                    <th>Nro Guia</th>
                    <th>Fecha</th>
                    <th>Proveedor</th>
                    <th>RUC</th>
                    <th>Total</th>
                    <th>Origen</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@stop

@section('js')
<script>
moment.locale('es');

var table;

$(document).ready(function() {
    $('.select2-proveedor').select2({
        theme: 'bootstrap4',
        ajax: {
            url: '{{ route("admin.entidades.select2") }}',
            dataType: 'json',
            type: 'POST',
            data: function(params) { return { q: params.term }; },
            processResults: function(data) { return { results: data }; }
        },
        placeholder: 'Todos los proveedores',
        allowClear: true
    });

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
    });

    table = $('#tablaCompras').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: "{{ route('admin.compras.list') }}",
            dataType: "json",
            type: "POST",
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: function(d) {
                d.drCustomRanges = $('input[name="drCustomRanges"]').val();
                d.proveedor_id = $('#filtroProveedor').val();
                d.alm_id = $('#almSelect').val();
                d.origen = $('#filtroOrigen').val();
            }
        },
        columns: [
            { data: 'serie', render: function(d, t, r) { return (r.serie || '') + '-' + (r.numero || ''); } },
            { data: 'fecha_de_emision', render: function(d) { return d ? moment(d).format('DD/MM/YYYY') : ''; } },
            { data: 'proveedor' },
            { data: 'ruc' },
            { data: 'total_formato', orderable: false },
            { data: 'origen', orderable: false },
            { data: 'acciones', orderable: false, searchable: false }
        ],
        order: [[1, 'desc']],
        language: { url: "//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json" }
    });

    $('#btnFiltrar').click(function() { table.ajax.reload(); cargarStats(); });
    $('#almSelect').change(function() { table.ajax.reload(); cargarStats(); });
    $('#filtroOrigen').change(function() { table.ajax.reload(); cargarStats(); });

    $(document).on('click', '.btn-anular', function() {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Anular compra?',
            text: 'Se revertira el stock de todos los items.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Si, anular',
            confirmButtonColor: '#d33'
        }).then(function(result) {
            if (!result.isConfirmed) return;
            $.ajax({
                url: '{{ url("admin/compras-insumos") }}/' + id,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
            }).done(function(res) {
                Swal.fire({ icon: 'success', title: res.message });
                table.ajax.reload();
                cargarStats();
            }).fail(function(err) {
                var msg = err.responseJSON ? err.responseJSON.message : 'Error';
                Swal.fire('Error', msg, 'error');
            });
        });
    });

    cargarStats();
});

function cargarStats() {
    $.get('{{ route("admin.compras.stats") }}', {
        drCustomRanges: $('input[name="drCustomRanges"]').val(),
        proveedor_id: $('#filtroProveedor').val(),
        alm_id: $('#almSelect').val(),
        origen: $('#filtroOrigen').val()
    }).done(function(s) {
        $('#statsCount').text(s.count || 0);
        $('#statsTotal').text('S/ ' + (s.total || '0.00'));
        $('#statsSunat').text('SUNAT ' + (s.sunat || 0));
        $('#statsInformal').text('INFORMAL ' + (s.informal || 0));
        $('#statsTraslado').text('TRASLADO ' + (s.traslado || 0));
        $('#statsManual').text('MANUAL ' + (s.manual || 0));
    });
}
</script>
@stop
