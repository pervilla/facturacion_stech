@extends('adminlte::page')
@section('title', 'Comprobantes')

@section('content_header')
@stop

@section('content')
    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-lg-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Ingresos/Salidas</h3>
                            <div class="card-tools align-items-end">
                                <div class="input-group input-group-sm col-lg-12 float-right" style="margin-top:0px;">
                                    {{-- Prepend slot and custom ranges enables --}}
                                    @php
                                        $config = [
                                            'timePicker' => false,
                                            'startDate' => "js:moment().format('01/MM/YYYY');",
                                            'endDate' => 'js:moment()',
                                            'locale' => ['format' => 'DD/MM/YYYY', 'applyLabel' => 'Aplicar', 'cancelLabel' => 'Cancelar', 'fromLabel' => 'De', 'toLabel' => 'A', 'customRangeLabel' => 'Personalizada', 'daysOfWeek' => ['Do', 'Lu', 'Ma', 'Mi', 'Ju', 'Vi', 'Sa'], 'monthNames' => ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'], 'firstDay' => 1],
                                        ];
                                    @endphp
                                    @push('js')
                                        <script>
                                            moment.locale('es');
                                        </script>
                                    @endpush                                    
                                    <x-adminlte-date-range name="drCustomRanges" enable-default-ranges="Últimos 30 días" :config="$config">      
                                        <x-slot name="prependSlot">
                                            <div class="input-group-text text-primary">
                                                <i class="fas fa-lg fa-calendar-alt"></i>
                                            </div>
                                        </x-slot>
                                        <x-slot name="appendSlot">
                                            <x-adminlte-button id="buscar" name="buscar" theme="primary" label="Buscar" icon="fa fa-search"/>
                                            <a href="{{ url('admin/movimientos/nuevo') }}" class="btn btn-success"><i class="fas fa-new"></i>Nuevo</a>
                                        </x-slot>                                  
                                    </x-adminlte-date-range>
                                </div>
                            </div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="lista_comprobantes" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>FECHA</th>
                                        <th>TIPO</th>
                                        <th>SERIE</th>
                                        <th>NUMERO</th>
                                        <th>RUC/DNI</th>
                                        <th>NOMBRE/RAZON SOCIAL</th>
                                        <th>MONEDA</th>
                                        <th>TOTAL</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                    <!-- /.card -->
                </div>
                <!-- /.col-md-6 -->
            </div>
            <!-- /.row -->

        </div>
        <!-- /.container-fluid -->
    </div>
    <!-- /.content -->








@stop

@section('css')
    <!--link rel="stylesheet" href="/css/admin_custom.css"-->
    <style>
        .dataTables_filter {
            float: right;
        }

        .dataTables_info {
            float: left;
        }
    </style>

@stop
@section('plugins.Daterangepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Inputmask', true)
@section('plugins.Toastr', true)
@section('plugins.Daterangepicker', true)
@section('js')
    <script>
        $(document).ready(function() {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });
            $("#nuevo").show();
            $("#editar").hide();
            $("#guardar").hide();
            $("#cancelar").hide();
            $("#importar").hide();



            var dtable = $('#lista_comprobantes').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/movimientos/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        busqueda: function() {
                            return $("input#factura").val();
                        },
                        drCustomRanges: function() {
                            return $('input#drCustomRanges').val();
                        },
                    }
                },
                columns: [{
                        data: 'id'
                    }, //0
                    {
                        data: 'fecha_de_emision',
                        render: function(data, type, row, meta) {
                            return moment(data).format('DD/MM/YYYY');
                        }
                    },
                    {
                        data: 'tipo_documento'
                    },
                    {
                        data: 'serie'
                    }, //3
                    {
                        data: 'numero'
                    },
                    {
                        data: 'ruc'
                    },
                    {
                        data: 'razon_social'
                    },
                    {
                        data: 'moneda_id',
                        render: function(data, type, row, meta) {
                            let country = '';
                            switch (data) {
                                case 1:
                                    moneda = "PEN";
                                    break;
                                case 2:
                                    moneda = "USD";
                                    break;
                                case 3:
                                    moneda = "EUR";
                            }
                            return moneda;
                        }
                    },
                    {
                        data: 'total_a_pagar',
                        render: $.fn.dataTable.render.number(',', '.', 2, '')
                    }, //3
                    {
                        data: 'id',
                        render: function(data, type, row, meta) {
                            var mas =
                                '<a class="eliminarcaja" href="{{ url("admin/ticket/printpdf") }}/'+data+'" data-href="" class="text-muted"><i class="fa fa-file-pdf text-danger"></i></a>';
                            var men =
                                '<a class="eliminarcaja" href="{{ url("admin/ticket/printid") }}/'+data+'" data-href="" class="text-muted"><i class="fa fa-print"></i></a>';
                            var eli =
                                '<a class="eliminarcaja" href="#" data-href="" class="text-muted"><i class="fa fa-trash text-muted"></i></a>';
                            return mas + '&nbsp&nbsp ' + men + '&nbsp&nbsp ' + eli
                        }
                    },
                ],
                dom: 'Bfrtip',


            });
            
            $('#busqueda').keydown(function(event) {
                var keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                }
            });
            $("#buscar").click(function() {
                dtable.ajax.reload();

            });

        });
    </script>
@stop
