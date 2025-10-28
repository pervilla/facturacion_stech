@extends('adminlte::page')

@section('title', 'Control de Caja')

@section('content_header')

@stop

@section('content')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    @foreach ($almacenes as $almacen)
                        <a href="{{ route('admin.caja.listado', $almacen->alm_id) }}" id="{{ $almacen->alm_id }}"
                            class="btn btn-app bg-{{ $almacen->alm_id == $IDalmacen ? $almacen->alm_color : 'default' }}">
                            <i class="fas fa-inbox"></i>{{ $almacen->alm_nombre }}</a>
                        @php
                            if ($almacen->alm_id == $IDalmacen) {
                                $color = $almacen->alm_color;
                                $hiddenT = true;
                            }
                        @endphp
                    @endforeach
                </div>
            </div>
        </div><!-- /.container-fluid -->
    </section>
    <?php
    $mes_ar = ['01' => 'ENE', '02' => 'FEB', '03' => 'MAR', '04' => 'ABR', '05' => 'MAY', '06' => 'JUN', '07' => 'JUL', '08' => 'AGO', '09' => 'SEP', '10' => 'OCT', '11' => 'NOV', '12' => 'DIC'];
    ?>
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-6">
                    <div class="card card-<?= $color ?>">
                        <div class="card-header">
                            <h3 class="card-title">MOVIMIENTO DE CAJAS</h3>
                            <div class="card-tools">
                                <div class="input-group input-group-sm mb-12">
                                    <div class="input-group-prepend">
                                        <button type="button" class="btn btn-danger">Mes</button>
                                    </div>
                                    <select id="mes" name="mes" class="form-control">
                                        <option value="<?= date('m', strtotime('-4 month')) ?>"
                                            data-anio="<?= date('Y', strtotime('-4 month')) ?>"
                                            <?= $mes == date('m', strtotime('-4 month')) ? 'selected="selected"' : '' ?>>
                                            <?= date('Y', strtotime('-4 month')) ?>-<?= $mes_ar[date('m', strtotime('-4 month'))] ?>
                                        </option>
                                        <option value="<?= date('m', strtotime('-3 month')) ?>"
                                            data-anio="<?= date('Y', strtotime('-3 month')) ?>"
                                            <?= $mes == date('m', strtotime('-3 month')) ? 'selected="selected"' : '' ?>>
                                            <?= date('Y', strtotime('-3 month')) ?>-<?= $mes_ar[date('m', strtotime('-3 month'))] ?>
                                        </option>
                                        <option value="<?= date('m', strtotime('-2 month')) ?>"
                                            data-anio="<?= date('Y', strtotime('-2 month')) ?>"
                                            <?= $mes == date('m', strtotime('-2 month')) ? 'selected="selected"' : '' ?>>
                                            <?= date('Y', strtotime('-2 month')) ?>-<?= $mes_ar[date('m', strtotime('-2 month'))] ?>
                                        </option>
                                        <option value="<?= date('m', strtotime('-1 month')) ?>"
                                            data-anio="<?= date('Y', strtotime('-1 month')) ?>"
                                            <?= $mes == date('m', strtotime('-1 month')) ? 'selected="selected"' : '' ?>>
                                            <?= date('Y', strtotime('-1 month')) ?>-<?= $mes_ar[date('m', strtotime('-1 month'))] ?>
                                        </option>
                                        <option value="<?= date('m') ?>" data-anio="<?= date('Y') ?>"
                                            <?= $mes == date('m') ? 'selected="selected"' : '' ?>>
                                            <?= date('Y') ?>-<?= $mes_ar[date('m')] ?></option>

                                    </select>

                                    <div class="input-group-append">
                                        <span class="input-group-text"><i class="far fa-calendar-alt"></i></span>
                                    </div>

                                </div>
                            </div>
                        </div>
                        <!-- /.card-header -->
                        <?php $session = session(); ?>



                        {{-- Setup data for datatables --}}
                        <div class="card-body table-responsive p-0">
                            @php
                                $heads = [
                                    'DIA',
                                    'CAJA',
                                    'RESPONSABLE',
                                    'ESTADO',
                                    ['label' => 'OPCIONES', 'no-export' => true],
                                ];
                                $config = [
                                    'order' => [[1, 'desc']],
                                    'columns' => [null, null, null, null, ['orderable' => false]],
                                ];
                                $config['paging'] = false;
                                $config['lengthChange'] = false;
                                $config['searching'] = false;
                                $config['info'] = false;
                                $config['ordering'] = true;
                                $config['autoWidth'] = false;
                                $config['responsive'] = true;
                            @endphp

                            <x-adminlte-datatable id="cajas_dia" :heads="$heads" head-theme="default" :config="$config"
                                striped hoverable bordered compressed>
                                @foreach ($cajas as $caja)
                                    <tr>
                                        <td>{{ \Carbon\Carbon::createFromFormat('Y-m-d H:i:s', $caja->CAJ_FECHA)->format('d') }}
                                        </td>
                                        <td>{{ $caja->CAJ_NRO }}</td>
                                        <td>{{ $caja->name }}</td>
                                        <td>{!! $caja->CAJ_ESTADO == 0
                                            ? '<small class="text-danger mr-1">CERRADO</small>'
                                            : '<small class="text-success mr-1">ABIERTO</small>' !!}
                                        </td>
                                        <td>
                                            <?= $caja->CAJ_ESTADO == 0 ? '<a class="imprimircaja" href="#" data-href="' . $caja->CAJ_NRO . '"> <i class="fas fa-print"></i></a>' : ''; ?> &nbsp;
                                            <a class="openPopup" data-href="{{ url('admin/caja/ver_caja') . '/' . $caja->CAJ_NRO }}/0/"><i class='fas fa-eye'></i></a> &nbsp;
                                            <?= $caja->CAJ_ESTADO == 0 ? '<a href="' . url('caja/editarcaja') . '/' . $caja->CAJ_NRO . '/' . $caja->CAJ_NRO . '" class="text-muted"><i class="fas fa-lock text-maroon"></i></a>' : '<a href="' . url('caja/bloqueacaja') . '/' . $caja->CAJ_NRO . '/' . $caja->CAJ_NRO . '" " class="text-muted"><i class="fa fa-unlock text-success"></i></a>' ?>&nbsp;
                                            <?= $caja->CAJ_ESTADO == 0 ? '<a class="editarcaja" href="#" data-href="' . $caja->CAJ_NRO . '"><i class="fa fa-edit"></i></a>' : '' ?>&nbsp;
                                            <?= $caja->CAJ_ESTADO == 0 ? '<a class="eliminarcaja" href="#" data-href="' . $caja->CAJ_NRO . '" class="text-muted"><i class="fa fa-trash"></i></a>' : '' ?>
                                            &nbsp;

                                        </td>
                                    </tr>
                                @endforeach
                            </x-adminlte-datatable>
                        </div>
                        {{-- End data for datatables --}}

                        <div class="card-body table-responsive p-0">
                            <table id="cajas_diario" class="table table-striped table-valign-middle">
                                <thead>
                                    <tr>
                                        <th style="width: 10px">DIA</th>
                                        <th>CAJA</th>
                                        <th>RESPONSABLE</th>
                                        <th style="width: 40px">ESTADO</th>
                                        <th style="width: 180px"></th>
                                    </tr>
                                </thead>


                                </tbody>
                            </table>
                        </div>
                        <!-- /.card-body -->
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col -->
                <div class="col-md-6">
                    <div class="card card-<?= $color ?>">
                        <div class="card-header">
                            <h3 class="card-title">CAJA</h3>
                            <input type="hidden" id="LOCAL" name="LOCAL" value="<?= $session->get('caja') ?>">
                            <div class="card-tools"></div>
                        </div>
                        <!-- /.card-header -->
                        <div class="card-body">
                            <div class="row">
                                <div class="col-sm-2">
                                    <!-- text input -->
                                    <div class="form-group">
                                        <label>Caja Nro</label>
                                        <input type="text" class="form-control" id="CAJ_NRO" name="CAJ_NRO"
                                            value='0' readonly>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group">
                                        <label>Fecha</label>
                                        <input type="text" class="form-control" id="CAJ_FECHA" readonly>

                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label>Responsable</label>
                                        <select class="form-control" name="VEM_CODVEN" id="VEM_CODVEN">
                                            <!-- disabled="disabled" -->
                                            <option value="">-- Seleccione --</option>
                                            @foreach ($users as $user)
                                                <option value="{{ $user->id }}">{{ $user->id }} -
                                                    {{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="card card-<?= $color ?>">
                                    <div class="card-header">
                                        <h3 class="card-title">Movimientos de Caja</h3>
                                    </div>
                                    <!-- /.card-header -->
                                    <div class="card-body p-0">
                                        <table id="cajas_diario_movimientos"
                                            class="table table-striped table-valign-middle">
                                            <thead>
                                                <tr>
                                                    <th>TIPO</th>
                                                    <th>DESCRIPCION</th>
                                                    <th>MONTO</th>
                                                    <th style="width: 10px"></th>
                                                </tr>
                                            </thead>
                                            <tbody></tbody>
                                            <tr>
                                                <th><button type="button" class="btn btn-primary" data-toggle="modal"
                                                        data-target="#modal-movimiento">Agregar</button></th>
                                                <th></th>
                                                <th></th>
                                                <th></th>
                                            </tr>
                                        </table>

                                    </div>
                                    <!-- /.card-body -->
                                </div>
                            </div>
                            <div id="cerrar_caja" style="display: true">
                                <div class="col-sm-12 row">
                                    <div class="input-group mb-3">
                                        <div class="input-group-prepend"><span class="input-group-text"> Serie:</span>
                                        </div>
                                        <input type="text" class="form-control" id="CAJ_NUMSER" readonly>
                                        <input type="text" class="form-control" value="Nro Fac/Bol/Guia:" readonly>
                                        <input type="number" class="form-control" id="CAJ_NUMFAC" readonly>
                                        <input type="text" class="form-control" value="Monto Efectivo:" readonly>
                                        <span class="input-group-append"><input type="number" min="0"
                                                step=".01" class="form-control" id="CAJ_EFECTIVO"></span>
                                    </div>


                                </div>
                            </div>
                            <!-- /.card-body -->
                            <div class="card-footer">
                                <button type="button" id="btn_cancelar" class="btn btn-danger">Cancelar</button>
                                <button type="button" id="btn_cerrar" class="btn btn-<?= $color ?>">Guardar</button>
                            </div>
                        </div>

                    </div>
                </div>
                <!-- /.col -->
            </div>

        </div><!-- /.container-fluid -->
    </section>

    <!-- Modal -->
    <div class="modal fade" id="modal-movimiento">
        <div class="modal-dialog">
            <div class="modal-content bg-primary">
                <div class="modal-header">
                    <h4 class="modal-title">Movimiento de Caja</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="card-body">
                        <div class="form-group row">
                            <label for="cmvtipo" class="col-sm-2 col-form-label">Motivo</label>
                            <div class="col-sm-10">
                                <select class="form-control" id="CMV_TIPO">
                                    <option value="">-- Seleccione --</option>
                                    @foreach ($motivo_gasto as $motivo)
                                        <option value="{{ $motivo->id }}">{{ $motivo->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row" id="DV_CMV_CODVEN">
                            <label for="cmvvend" class="col-sm-2 col-form-label">Trabaj</label>
                            <div class="col-sm-10">
                                <select class="form-control" name="CMV_CODVEN" id="CMV_CODVEN">
                                    <!-- disabled="disabled" -->
                                    <option value="">-- Seleccione --</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->id }} - {{ $user->name }}
                                        </option>
                                    @endforeach
                                </select>

                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="cvmmotivo3" class="col-sm-2 col-form-label">Motivo</label>
                            <div class="col-sm-10">
                                <input type="text" class="form-control" id="CMV_DESCRI" placeholder="Motivo"
                                    style="text-transform:uppercase">
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="cvmmonto3" class="col-sm-2 col-form-label">Monto</label>
                            <div class="col-sm-10">
                                <input type="number" class="form-control" id="CMV_MONTO" placeholder="0.00">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-outline-light" data-dismiss="modal">Cerrar</button>
                    <button type="button" id="movimientos" class="btn btn-outline-light">Guardar</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
    <!-- Modal cAJA -->
    <div class="modal fade" id="myCaja" role="dialog">
        <div class="modal-dialog">
            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">Reporte de Caja</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body"></div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal cAJA -->

    <!-- /.content -->




@stop
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Sweetalert2', true)
@section('js')
    <script type="text/javascript">
        $(function() {
            var nro_caja = 0;
            $('.openPopup').on('click', function() {
                var dataURL = $(this).attr('data-href');
                $('#myCaja').find('.modal-body').load(dataURL, function() {
                    $('#myCaja').modal({
                        show: true
                    });
                });
            });


            var dtable = $('#cajas_diario_movimientos').DataTable({
                ajax: {
                    url: "{{ url('admin/caja/listar_movimientos/') }}",
                    type: "POST",
                    dataType: "json",
                    data: {
                        id: function() {
                            return nro_caja;
                        },
                        _token: "{{ csrf_token() }}",
                    },
                },
                columns: [{
                        data: 'name'
                    },
                    {
                        data: 'CMV_DESCRIPCION'
                    },
                    {
                        data: 'CMV_MONTO'
                    },
                    {
                        data: 'CMV_MONTO',
                        render: function(data, type, row, meta) {
                            var rpt =
                                "<button id='eliminaMovim' class='btn btn-block bg-primary btn-sm'><i class='fas fa-trash'></i></button>";
                            return rpt
                        }
                    },
                ],
                paging: false,
                ordering: false,
                info: false,
                bFilter: false,
                searching: false,
            });
            $('#cajas_diario_movimientos tbody').on('click', '#eliminaMovim', function(event) {
                var data = dtable.row($(this).parents('tr')).data();
                if (confirm('Eliminar Movimiento!')) {
                    $.post("{{ url('admin/caja/eliminar_movimiento/') }}", {
                            _token: "{{ csrf_token() }}",
                            id: data.CMV_NRO
                        },
                        function(htmlexterno) {
                            dtable.ajax.reload();
                        }
                    );
                }
            });
            $('.editarcaja').on('click', function() {
                var idcaja = $(this).attr('data-href');
                nro_caja = idcaja;
                dtable.clear().draw();
                $.post("{{ url('admin/caja/get_cajas_dia/') }}", {
                    _token: "{{ csrf_token() }}",
                    id: idcaja
                }, function(rpta) {
                    $('#CAJ_NRO').val(rpta.CAJ_NRO);
                    $('#CAJ_NUMSER').val(rpta.CAJ_NUMSER);
                    $('#CAJ_NUMFAC').val(rpta.CAJ_NUMFAC);
                    $('#CAJ_EFECTIVO').val(rpta.CAJ_EFECTIVO);
                    $('#VEM_CODVEN option[value="' + rpta.CAJ_CODVEN + '"]').attr("selected",
                        "selected");

                    const date1 = new Date(rpta.CAJ_FECHA);
                    const date = new Date(date1.toISOString().slice(0, 19).replace('T', ' '));
                    yr = date.getFullYear();
                    month = date.getMonth() + 1;
                    month = month < 10 ? '0' + month : month;
                    day = date.getDate() < 10 ? '0' + date.getDate() : date.getDate();
                    newDate = day + '-' + month + '-' + yr;
                    $('#CAJ_FECHA').val(newDate);
                }, "json");
                dtable.ajax.reload();
            });

            $('.eliminarcaja').on('click', function() {
                var idcaja = $(this).attr('data-href');
                nro_caja = idcaja;
                $.post("{{ url('admin/caja/eliminarcaja/') }}", {
                    _token: "{{ csrf_token() }}",
                    id: idcaja
                }, function(rpta) {
                    location.reload(true);
                }, "json");
                dtable.ajax.reload();
            });
            
            $('.imprimircaja').on('click', function() {
                var idcaja = $(this).attr('data-href');
                nro_caja = idcaja;
                $.post("{{ url('admin/caja/print_caja/') }}", {
                    _token: "{{ csrf_token() }}",
                    id: idcaja
                }, function(rpta) {                    
                    $.post( "https://localhost/printermax/public/api/printer2", {datos : JSON.stringify(rpta.datos) });
                    Swal.fire({
                            title: "Imprimir",
                            text: "ticket ...",
                            icon: "success",
                            timer: 1500,
                            showConfirmButton: false,
                            allowOutsideClick: false
                        });
                }, "json");
            });
            $("#movimientos").click(function() {
                var nro_caja = $("#CAJ_NRO").val();
                $.post("{{ url('admin/caja/movimientos/') }}/" + nro_caja, {
                    _token: "{{ csrf_token() }}",
                    cmv_tipo: $("select#CMV_TIPO option:checked").val(),
                    cmv_codven: $("select#CMV_CODVEN option:checked").val(),
                    cmv_descri: $("#CMV_DESCRI").val(),
                    cvm_monto: $("#CMV_MONTO").val()
                }, function(htmlexterno) {
                    $("#modal-movimiento").modal('hide');
                    dtable.ajax.reload();
                });
            });

            $("#btn_cerrar").click(function() {
                $.post("{{ url('admin/caja/get_cajas_dia/') }}", {
                    _token: "{{ csrf_token() }}",
                    id: $("#CAJ_NRO").val(),
                    efec: $("#CAJ_EFECTIVO").val()
                }, function(htmlexterno) {
                    let timerInterval;
                    Swal.fire({
                        title: "Caja",
                        html: "Se guardo correctamente",
                        timer: 1000,
                        timerProgressBar: true,
                        didOpen: () => {
                            Swal.showLoading();
                            const timer = Swal.getPopup().querySelector("b");
                            timerInterval = setInterval(() => {
                                timer.textContent = `${Swal.getTimerLeft()}`;
                            }, 100);
                        },
                        willClose: () => {
                            clearInterval(timerInterval);
                        }
                    });

                });
            });
            $("#btn_cancelar").click(function() {
                dtable.clear().draw();
                $('#CAJ_NRO').val('');
                $('#CAJ_NUMSER').val('');
                $('#CAJ_NUMFAC').val('');
                $('#CAJ_EFECTIVO').val('');
                $('#CAJ_FECHA').val('');
            });

        });
    </script>
@stop
