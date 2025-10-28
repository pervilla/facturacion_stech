@extends('adminlte::page')

@section('title', 'Control de Caja')

@section('content_header')
    <h1 class="m-0 text-dark">Control de Caja</h1>
@stop

@section('content')
<!-- Content Header (Page header) -->
<section class="content-header">
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-3">
                    <div class="sticky-top mb-3">
                        <div class="card shadow">
                            <div class="card-header">
                                <h4 class="card-title">Local</h4>
                            </div>
                            <div class="card-body">
                                @foreach($almacenes as $almacen)
                                    <a href="{{route('admin.caja.ingreso.edit', $almacen->alm_id)}}" id="{{$almacen->alm_id}}" class="btn btn-app bg-{{ $almacen->alm_id==$IDalmacen ? $almacen->alm_color : 'default' }}">
                                        <i class="fas fa-inbox"></i>{{$almacen->alm_nombre}}</a>
                                        @php
                                        if($almacen->alm_id==$IDalmacen){
                                            $color = $almacen->alm_color;
                                            if($cajas->isNotEmpty()){
                                                $responsable = $cajas[0]->name;
                                                $IDresponsable = $cajas[0]->id; 
                                            }
                                            
                                            $hiddenT  = true;
                                        } 
                                    @endphp
                                @endforeach
                            </div>
                        </div>
    
                        <div class="card card-<?=$color;?> shadow">
                            <div class="card-header border-0">
                                <h3 class="card-title">Cajas del Día</h3>                       
                            </div>
                            {{-- Setup data for datatables --}}
                            @php
                            $heads = ['CAJA','RESPONSABLE',['label' => 'ESTADO', 'no-export' => true, 'width' => 5],];
                            $config = ['order' => [[1, 'asc']],'columns' => [null, null, ['orderable' => false]],];
                            $config['paging'] = false;
                            $config['lengthChange'] = false;
                            $config['searching'] = false;
                            $config['info'] = false;
                            $config['ordering']=false;
                            $config['autoWidth'] = false;
                            $config['responsive'] = true;                            
                            @endphp
                            <div class="card-body table-responsive p-0">
                            <x-adminlte-datatable id="cajas_dia" :heads="$heads" head-theme="default" :config="$config"
                            striped hoverable bordered compressed>
                                @foreach($cajas as $caja)
                                <tr>
                                    <td>{{ $caja->CAJ_NRO }}</td>
                                    <td>{{ $caja->name }}</td>
                                    <td><a class="btn btn-xs btn-default text-primary mx-1 shadow" title="Edit">
                                    <i class="fa fa-lg fa-fw {{$caja->CAJ_ESTADO==1 ? 'fa-eye' : 'fa-print'}}"></i></a>                              
                                    </td>
                                </tr>
                                @endforeach
                            </x-adminlte-datatable>
                            </div>
                        </div>                    
                    </div>
                </div>
    
                <div class="col-md-9">                
                    <div id="caja_apertura" class="card card-<?=$color;?> shadow">
                        <div class="card-header">
                            <h3 class="card-title"><marquee>
                                @foreach($almacenes as $almacen)
                                    {{ $almacen->alm_id==$IDalmacen ? $almacen->alm_nombre : '' }}
                                @endforeach        
                                @if($IDalmacen==0) Almacen no Seleccionado @endif                     
                            </marquee></h3>
                        </div>
                        <div class="card-body">
                            <input type="hidden" id="LOCAL" name="LOCAL" value="">
                            <input type="hidden" id="ID_COMPROBANTE" name="ID_COMPROBANTE" value="">

                            <div class="row">
                                <div class="col-sm-2">
                                    <!-- text input -->
                                    <div class="form-group">
                                        <label>Caja Nro</label>
                                        <input type="text" id="CAJ_NRO" class="form-control" readonly value="{{ session('caja') }}">                                
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="form-group">
                                        <label>Fecha</label>
                                        <input type="text" id="CAJ_FECHA" class="form-control" readonly value="<?=date('d-m-Y')?>">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group">
                                        <label>Responsable</label>
                                        <select class="form-control" name="VEM_CODVEN" id="VEM_CODVEN" {{$IDresponsable?'disabled="disabled"':''}}> <!-- disabled="disabled" -->
                                            <option value="">-- Seleccione --</option>
                                            @foreach($users as $user)
                                                <option value="{{ $user->id }}" {{ $user->id==$IDresponsable ? 'selected' : ''}}>{{ $user->id }} - {{ $user->name }}</option> 
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>                       
                        </div>
                        <div class="card-footer">
                            <button type="button" id="btn_abrir" class="btn btn-<?=$color;?>" style="{{$IDresponsable?'display:none':''}}">Asignar Responsable</button>
                            <button type="button" id="btn_editar" class="btn btn-<?=$color;?>" style="{{$IDresponsable?'':'display:none'}}" data-toggle="modal" data-target="#modal-modifica-caja">Editar Caja</button> 
                            <button type="button" id="btn_cerrar" class="btn btn-<?=$color;?> float-right" style="{{$IDresponsable?'':'display:none'}}">Cerrar Caja de {{$responsable}}</button>
                        </div>
                    </div>
                    <div id="caja_movimientos" class="card card-<?=$color;?> shadow" style="{{$IDresponsable?'':'display:none'}}">
                        <div class="card-header">
                            <h3 class="card-title">MOVIMIENTOS DE CAJA</h3>
                        </div>
                        <!-- /.card-header -->
                         {{-- Setup data for datatables --}}
                         @php
                         $heads = ['TIPO','DESCRIPCION','MONTO',['label' => '', 'no-export' => true, 'width' => 5],];
                         $config = ['order' => [[1, 'asc']],'columns' => [null, null,null, ['orderable' => false]],];
                         $config['paging'] = false;
                         $config['lengthChange'] = false;
                         $config['searching'] = false;
                         $config['info'] = false;
                         $config['ordering']=false;
                         $config['autoWidth'] = false;
                         $config['responsive'] = true;                            
                         @endphp
                         <div class="card-body table-responsive p-0">
                         <x-adminlte-datatable id="cajas_movimientos" :heads="$heads" head-theme="default" :config="$config"
                         striped hoverable bordered compressed>
                             @foreach($movimientos as $movimiento)
                             <tr>
                                 <td>{{ $movimiento->name }}</td>
                                 <td>{{ $movimiento->CMV_DESCRIPCION }}</td>
                                 <td>{{ $movimiento->CMV_MONTO }}</td>
                                 <td><a class="btn btn-xs btn-default text-primary mx-1 shadow" title="Edit">
                                 <i class="fa fa-lg fa-fw {{$movimiento->CMV_NRO==1 ? 'fa-eye' : 'fa-print'}}"></i></a>                              
                                 </td>
                             </tr>
                             @endforeach
                         </x-adminlte-datatable>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn btn-<?=$color;?>" data-toggle="modal" data-target="#modal-movimiento">Agregar Movimientos de Caja</button>
                        </div>
                    </div>
                    <div id="caja_cerrar" class="card card-<?=$color;?> shadow" style="display: none">
                        <div class="card-header">
                            <h3 class="card-title">CERRAR CAJA</h3>
                        </div>
                        <div class="card-body">                            
                            <div class="col-sm-12 row">
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-caret-right"></i> Serie:</span></div>
                                    <input type="text" class="form-control" placeholder="Serie" name="CAJ_NUMSER" id="CAJ_NUMSER">                            
                                    <input type="text" class="form-control" value="Nro Fac/Bol/Guia:" readonly>
                                    <input type="number" class="form-control" placeholder="Nro Fac/Bol/Guia" name="CAJ_NUMFAC" id="CAJ_NUMFAC">
                                    <input type="text" class="form-control" value="Monto Efectivo:" readonly>
                                    <input type="number" min="0" step=".01" class="form-control" placeholder="Monto Efectivo" name="CAJ_EFECTIVO" id="CAJ_EFECTIVO">
                                    <button type="button" id="btn_cerrar_caja" class="btn btn-success btn-flat">Cerrar Caja</button>
                                    <span class="input-group-append"><button type="button" id="btn_cancelar" class="btn btn-danger btn-flat">Cancelar</button></span>
                                </div>
                            </div>
                            <div id='tiempo_ap' class="col-sm-8 row" style="display: none">
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-caret-right"></i> Serie:</span></div>
                                    <input type="text" class="form-control" placeholder="Serie" name="CAJ_NUMSER2o" id="CAJ_NUMSER2o">                            
                                    <input type="text" class="form-control" value="Nro Fac/Bol/Guia:" readonly>
                                    <input type="number" class="form-control" placeholder="Nro Fac/Bol/Guia" name="CAJ_NUMFA2o" id="CAJ_NUMFA2o">
                                    <button type="button" id="btn_agrega_venta" class="btn btn-success btn-flat">Agregar Nuevas Ventas</button>
                                    <span class="input-group-append"><button type="button" id="btn_cancelar_ap" class="btn btn-danger btn-flat">Cancelar</button></span>
                                </div>
                            </div>
                            <div id='tiempo_inf' class="col-sm-8 row" style="display: none">
                                <div class="input-group mb-3">
                                    <div class="input-group-prepend"><span class="input-group-text bg-warning clock"> </span></div>
                                    <button type="button" id="btn_comprueba_venta" class="btn btn-success btn-flat">Buscar más Ventas</button>
                                    <span class="input-group-append"><button type="button" id="btn_cancelar_inf" class="btn btn-danger btn-flat">Cancelar</button></span>
                                </div>
                            </div>
                        </div>
                        <div class="overlay">
                            <i class="fas fa-2x fa-sync-alt fa-spin"></i>
                        </div>
                    </div> 
                </div>
            </div>
        </div>
    </section>
    
    <!-- Modal MOVIMIENTOS -->
    <div class="modal fade" id="modal-movimiento">
        <div class="modal-dialog">
            <div class="modal-content bg-<?=$color;?>">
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
                                        @foreach($motivo_gasto as $motivo)
                                            <option value="{{ $motivo->id }}">{{ $motivo->name }}</option> 
                                        @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row" id="DV_CMV_CODVEN">
                            <label for="cmvvend" class="col-sm-2 col-form-label">Trabaj</label>
                            <div class="col-sm-10">
                                <select class="form-control" id="CMV_CODVEN" name="CMV_CODVEN">
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->id }} - {{ $user->name }}</option> 
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label for="cvmmotivo3" class="col-sm-2 col-form-label">Motivo</label>
                            <div class="col-sm-10">
                                <input type="text" class="form-control" id="CMV_DESCRI" placeholder="Motivo" style="text-transform:uppercase">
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
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" id="movimientos" class="btn btn-primary">Guardar</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
    
    <!-- Modal MODIFICA CAJA -->
    <div class="modal fade" id="modal-modifica-caja">
        <div class="modal-dialog">
            <div class="modal-content bg-<?=$color;?>">
                <div class="modal-header">
                    <h4 class="modal-title">Modificar Caja</h4>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="card-body">
                        <div class="form-group row" id="DV_CMV_CODVEN2">
                            <label for="cmvvend" class="col-sm-2 col-form-label">Trabaj</label>
                            <div class="col-sm-10">
                                <select class="form-control" id="CMV_CODVEN2" name="CMV_CODVEN2">
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->id }} - {{ $user->name }}</option> 
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                    <button type="button" id="modificaCaja" class="btn btn-primary">Guardar</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->
    <!-- /.content -->
@stop
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Sweetalert2', true)
@section('js')
<script type="text/javascript">

    $(function() {

        @if (Session::has('success'))
        Swal.fire({
                    icon: 'warning',
                    title: 'Sin Local',
                    html: $('<div>')
                        .addClass('some-class')
                        .text('Usted no puede hacer ventas porque no tiene un Local y un responsable asignado. Complete el proceso e intente de nuevo'),
                    animation: false,
                    customClass: 'animated tada'
                    })
        @endif

        var control = function(vendedor,nombre){
                $('#caja_cerrar').slideUp();
                $('#caja_movimientos').slideDown();
                $("#btn_abrir").slideUp();
                $("#btn_editar").slideDown();
                $("#btn_cerrar").slideDown();
                $("#VEM_CODVEN").attr("disabled", true);               
                $("#btn_cerrar").text('Cerrar Caja de '+nombre);
                $("#VEM_CODVEN option[value='"+vendedor+"']").attr("selected", "selected");
                $("#CMV_CODVEN option[value='"+vendedor+"']").attr("selected", "selected");
                $("#CMV_CODVEN2 option[value='"+vendedor+"']").attr("selected", "selected");
            };
        
        //Boton para abrir caja
        $("#btn_abrir").click(function () {    
            var caja = {{session('caja')?session('caja'):0}}; 
            var vendedor = $("#VEM_CODVEN").val();
            var nombre = $("#VEM_CODVEN option:selected").text(); 
            if (vendedor == 0 || caja == 0){
                Swal.fire({
                    icon: 'warning',
                    title: 'Sin Local',
                    html: $('<div>')
                        .addClass('some-class')
                        .text('Seleccione primero un Local y luego seleccione un responsable.'),
                    animation: false,
                    customClass: 'animated tada'
                    })
            }else{
                
            $.post("{{ url('admin/caja/responsable/'.session('caja')) }}", {
                    "_token": "{{ csrf_token() }}",
                    responsable: vendedor,
                }, function(htmlexterno) {
                    control(vendedor,nombre);
                }); 
            }
        });   
        //Boton para actualizar Responsable
        $("#btn_editar").click(function () {         
            var vendedor = $("#CMV_CODVEN2").val();
            var nombre = $("#CMV_CODVEN2 option:selected").text();
            $.post("{{ url('admin/caja/responsable/'.session('caja')) }}", {
                    "_token": "{{ csrf_token() }}",
                    responsable: vendedor,
                }, function(htmlexterno) {
                    control(vendedor,nombre);
                }); 
        }); 
        //Boton para cerrar caja
        $("#btn_cerrar").click(function () {
            $('.overlay').show();
            $('#caja_cerrar').slideDown();
            $('#caja_movimientos').slideUp();
            $('#tiempo_ap').hide();
            $('#tiempo_inf').hide();
            tiempo = { hora: 0, minuto: 0, segundo: 0 };
            running_time = null;
            //hora();
            $(this).slideUp();
            $.post("{{ url('admin/caja/ultimaventa') }}", {"_token": "{{ csrf_token() }}"}, function (rpta) {
                console.log(rpta);
if(rpta.success!=null){
    $("#CAJ_NUMSER").val(rpta.success.serie);
                $("#CAJ_NUMFAC").val(rpta.success.numero);
                $("#ID_COMPROBANTE").val(rpta.success.id);                
                
                $("#CAJ_EFECTIVO").focus();
}
$('.overlay').hide();
$("#CAJ_EFECTIVO").focus();   

            }, "json");
        });

        $("#movimientos").click(function () {
            $.post("{{ url('admin/caja/movimientos/'.session('caja')) }}", {
                _token: "{{ csrf_token() }}",
                cmv_tipo: $( "select#CMV_TIPO option:checked" ).val(),
                cmv_codven: $( "select#CMV_CODVEN option:checked" ).val(),
                cmv_descri: $("#CMV_DESCRI").val(),
                cvm_monto:$("#CMV_MONTO").val()
            }, function (htmlexterno) {
                location.reload(true);
            });
        });

        $("#btn_cerrar_caja").click(function () {        
    if($("#CAJ_EFECTIVO").val()>0){
        Swal.fire({
            title: "Cerrar Caja",
            html: '<b>¿Vas a cerrar esta caja.?</b></br><blockquote class="quote-success"><h5>Atención!</h5><p>“Si no pusiste bien el monto u olvidaste de agregar un movimiento...</br>ANÓTALO en OBSERVACIONES.”</br><b>** No intentes arreglarlo…</br>Simplemente no puedes!!! **</b></br>Gracias.</p></blockquote>',
            icon: "warning",
            showCancelButton: true,
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33",
            confirmButtonText: "Si quiero cerrar la caja"
            }).then((result) => {
            if (result.isConfirmed) {
                $.post("{{ url('admin/caja/cerrarcaja') }}", {
                    _token: "{{ csrf_token() }}",
                    ID_COMPROBANTE:$("#ID_COMPROBANTE").val(),
                    CAJ_NUMSER:$("#CAJ_NUMSER").val(),
                    CAJ_NUMFAC:$("#CAJ_NUMFAC").val(),
                    CAJ_EFECTIVO:$("#CAJ_EFECTIVO").val()
                        }, function (htmlexterno) {
                            location.reload(true);
                        });
            }else{
                Swal.fire({
                title: "Deleted!",
                text: "Errar es humano, perdonar es divino, rectificar es de sabios.",
                icon: "success"
                });
            }
            });
    }else{
        Swal.fire({
                title: "Error!",
                html: 'Ingresa el monto de tu caja <i class="fa-regular fa-face-angry"></i>',
                icon: "danger"
                });
    }
    });


    })
</script>
@stop