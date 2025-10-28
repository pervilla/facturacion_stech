@extends('adminlte::page')
@section('title', 'Clientes')

@section('content_header')
    <h1>Clientes</h1>
@stop

@section('content')
    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">

            <div class="row">
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Centro</h3>
                            <div class="card-tools">
                                <a href="#" class="btn btn-tool btn-sm">
                                    <i class="fas fa-download"></i>
                                </a>
                                <a href="#" class="btn btn-tool btn-sm">
                                    <i class="fas fa-bars"></i>
                                </a>
                            </div>
                        </div>
                        <div class="card-body table-responsive">
                            <table id="tabla_clientes" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>TIPO</th>
                                        <th>RUC/DNI</th>
                                        <th>NOMBRE/RAZON SOCIAL</th>
                                        <th>TELEFONO</th>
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
                <div class="col-lg-5">
                    <div class="card card-danger">
                        <div class="card-header">
                            <h3 class="card-title"><i class="far fa-user"></i></h3>
                        </div>
                        <div class="card-body">
                            <form class="form-horizontal text-sm">
                                <div class="card-body">
                                    <input id="Cliente_id" name="cliente_id" type="hidden">
                                    <input id="tipoCli" name="tipoCli" type="hidden">
                                    <div class="form-group row">
                                        <label for="tipo_cliente" class="col-sm-3 col-form-label">Tipo Cliente:</label>
                                        <div class="col-sm-9">
                                            <select class="form-control" name="tipo_cliente" id="tipo_cliente"
                                                required="" @readonly(true)>
                                                <option>Seleccionar</option>
                                                @foreach ($tipo_clientes as $value_tipo_clientes)
                                                    <option value="{{ $value_tipo_clientes['id'] }}">
                                                        {{ $value_tipo_clientes['tipo_cliente'] }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label id="lbl_DNI_RUC" for="ruc"
                                            class="col-sm-3 col-form-label">RUC/DNI:</label>
                                        <div class="col-sm-6">
                                            <input type="text" class="form-control" name="ruc" id="ruc"
                                                placeholder="RUC / DNI" required="" @readonly(true)>
                                        </div>
                                        <div class="col-sm-3">
                                            <button id="importar" class="btn btn-success"><i class="fa fa-search"></i>
                                                Buscar</button>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label id="lbl_RAZ_APE" for="razon_social" class="col-sm-3 col-form-label">Razón
                                            Social</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="razon_social" id="razon_social"
                                                placeholder="Razon Social / Nombres" required="" @readonly(true)>
                                        </div>
                                    </div>
                                    <div id="nombres">
                                        <div class="form-group row d-lg-none">
                                            <label for="nombres" class="col-sm-3 col-form-label">Nombres</label>
                                            <div class="col-sm-9">
                                                <input type="text" class="form-control" name="nombres" id="nombres"
                                                    placeholder="nombres" @readonly(true)>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="form-group row">
                                        <label for="domicilio1" class="col-sm-3 col-form-label">Domicilio:</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="domicilio1" id="domicilio1"
                                                placeholder="Domicilio" @readonly(true)>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="email" class="col-sm-3 col-form-label">Email:</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="email" id="email"
                                                placeholder="Email" @readonly(true)>
                                        </div>
                                    </div>

                                    <div class="form-group row d-lg-none">
                                        <label for="pagina_web" class="col-sm-3 col-form-label">Página web:</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="pagina_web" id="pagina_web"
                                                placeholder="pagina_web" @readonly(true)>
                                        </div>
                                    </div>
                                    <div class="form-group row d-lg-none">
                                        <label for="telefono_fijo_1" class="col-sm-3 col-form-label">Telefono fijo
                                            1:</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="telefono_fijo_1"
                                                id="telefono_fijo_1" placeholder="telefono_fijo_1" @readonly(true)>
                                        </div>
                                    </div>
                                    <div class="form-group row">
                                        <label for="telefono_movil_1" class="col-sm-3 col-form-label">Teléfono
                                            Movil:</label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" name="telefono_movil_1"
                                                id="telefono_movil_1" placeholder="Teléfono Movil" @readonly(true)>
                                        </div>
                                    </div>
                                </div>
                            </form>
                            <!-- /.form group -->

                            <div class="form-group">
                                <label></label>
                                <div class="row">
                                    <div class="col-12 btn-group">
                                        <button type="button" id="nuevo" name="nuevo" class="btn btn-primary"><i
                                                class="fas fa-plus"></i> Nuevo</button>

                                        <button type="button" id="editar" name="editar" class="btn btn-warning"><i
                                                class="fas fa-edit"></i> Editar</button>
                                        <button type="button" id="cancelar" name="cancelar" class="btn btn-danger"><i
                                                class="fas fa-times-circle"></i> Cancelar</button>
                                        <button type="button" id="guardar" name="guardar" class="btn btn-success"><i
                                                class="fas fa-save"></i> Guardar</button>

                                    </div>

                                </div>
                            </div>

                        </div>
                        <!-- /.card-body -->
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
@stop
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Inputmask', true)
@section('plugins.Toastr', true)
@section('plugins.SweetSwal.fire2', true)
@section('plugins.Sweetalert2', true)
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
            $('#CLI_FECHA_NAC').inputmask('dd/mm/yyyy', {
                'placeholder': 'dd/mm/yyyy'
            })
            var dtable = $('#tabla_clientes').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ url('admin/clientes/list') }}",
                    dataType: "json",
                    type: "POST",
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: {
                        busqueda: function() {
                            return $("input#busqueda").val();
                        },
                        tipoCli: function() {
                            return $('input:radio[name=RadioClientes]:checked').val();
                        }
                    }
                },
                columns: [{
                        data: 'id'
                    }, //0
                    {
                        data: 'tipo_cliente'
                    },
                    {
                        data: 'ruc'
                    },
                    {
                        data: 'razon_social'
                    }, //3
                    {
                        data: 'telefono_movil_1'
                    },
                    {
                        defaultContent: "<button class='btn btn-block btn-outline-primary btn-xs'>Ver</button>"
                    },
                ],

            });
            $('#tabla_clientes tbody').on('click', 'button', function() {
                var data = dtable.row($(this).parents('tr')).data();
                var tpcl = data['tipo_cliente_id'];
                console.log(data);
                $("input:hidden[name=cliente_id]").val(data['id']);
                $("input#ruc").val(data['ruc']).attr('readonly', true);
                $("input#razon_social").val(data['razon_social']).attr('readonly', true);
                $("input#domicilio1").val(data['domicilio1']).attr('readonly', true);
                $("input#telefono_movil_1").val(data['telefono_movil_1']).attr('readonly', true);
                $("input#email").val(data['email']).attr('readonly', true);
                $('select#tipo_cliente option[value="' + tpcl + '"]').removeAttr("selected").attr(
                    "selected", "selected").attr('readonly', true);
                $("#nuevo").show();
                $("#editar").show();
                $("#guardar").hide();
                $("#cancelar").hide();
                $("#importar").hide();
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

            $("#nuevo").click(function() {
                $("#nuevo").hide();
                $("#editar").hide();
                $("#guardar").show();
                $("#cancelar").show();
                $("#importar").show();
                $("input:hidden[name=cliente_id]").val('');
                $("select#tipo_cliente").removeAttr("selected").prop('selectedIndex', 0).removeAttr(
                    'readonly');
                $("input#ruc").val('').removeAttr('readonly');
                $("input#razon_social").val('').removeAttr('readonly');
                $("input#domicilio1").val('').removeAttr('readonly');
                $("input#telefono_movil_1").val('').removeAttr('readonly');
                $("input#email").val('').removeAttr('readonly');
                $('#tipo_cliente option[value=""]').attr("selected", "selected");
                $("input#estado").val('nuevo');
            });

            $("#editar").click(function() {
                $("#nuevo").hide();
                $("#editar").hide();
                $("#guardar").show();
                $("#cancelar").show();
                $("#importar").hide();


                $("input#ruc").removeAttr('readonly');
                $("input#razon_social").removeAttr('readonly');
                $("input#domicilio1").removeAttr('readonly');
                $("input#telefono_movil_1").removeAttr('readonly');
                $("input#email").removeAttr('readonly');
                $("input#estado").val('editar');
            });

            $("#cancelar").click(function() {
                $("#nuevo").show();
                $("#editar").hide();
                $("#guardar").hide();
                $("#cancelar").hide();
                $("#importar").hide();
                $("select#tipo_cliente").attr('readonly', true);
                $("input#ruc").attr('readonly', true);
                $("input#razon_social").attr('readonly', true);
                $("input#domicilio1").attr('readonly', true);
                $("input#telefono_movil_1").attr('readonly', true);
                $("input#email").attr('readonly', true);
                $("input#estado").val('editar');
            });

            $('.toastrDefaultSuccess').click(function() {
                toastr.success('Lorem ipsum dolor sit amet, consetetur sadipscing elitr.')
            });

            $("#guardar").click(function() {
                if ($.trim($("#razon_social").val()) == "") {
                    alert("Introduzca su nombre");
                } else if ($("#tipo_cliente").val() == 1 && $("input#ruc").val().length != 8) {
                    alert("DNI Incorrecto");
                } else if ($("#tipo_cliente").val() == 2 && $("input#ruc").val().length != 11) {
                    alert("RUC Incorrecto");
                } else {
                    $.post("{{ url('admin/clientes/store') }}", {
                        "_token": "{{ csrf_token() }}",
                        cliente_id: $("input:hidden[name=cliente_id]").val(),
                        tipo_cliente: $("#tipo_cliente option:selected").val(),
                        value_cliente: $("#tipo_cliente option:selected").text(),
                        ruc: $("input#ruc").val(),
                        razon_social: $("input#razon_social").val(),
                        domicilio1: $("input#domicilio1").val(),
                        telefono_movil_1: $("input#telefono_movil_1").val(),
                        email: $("input#email").val(),
                        est: $("input#estado").val()
                    }, function(htmlexterno) {
                        var datos = eval(htmlexterno);
                        dtable.ajax.reload();
                        $("#nuevo").trigger("click");
                    });
                }
            });

            $("#importar").click(async function() {
                try {
                    const ruc = $("input#ruc").val().trim();
                    if (!ruc) {
                        Swal.fire("Ingrese un DNI o RUC válido");
                        $("input#ruc").focus();
                        return;
                    }
                    // Realizamos la solicitud a la SUNAT.
                    const response = await $.post("{{ url('admin/clientes/getsunat') }}", {
                        ruc: ruc,
                        tipo: 2
                    });
                    const datos = typeof response === 'string' ? JSON.parse(response) : response;

                    if (datos.error) {
                        Swal.fire('DNI o RUC no válido o no registrado');
                        $("input#ruc").focus();
                    } else {
                        actualizarFormulario(datos);
                        if (datos.estado === 'nuevo') {
                            Swal.fire('Ingresa los datos faltantes. Luego presione Guardar');
                        } else {
                            manejarClienteExistente(datos.ruc);
                            Swal.fire(`El Número: ${datos.ruc} ya está registrado!`);
                        }
                    }
                } catch (error) {
                    console.error("Error en la consulta:", error);
                    Swal.fire("Ocurrió un error al consultar la SUNAT. Intente nuevamente.");
                }
            });

            // Función para actualizar el formulario con los datos obtenidos.
            function actualizarFormulario(datos) {
                $("input#ruc").val(datos.ruc);
                $("input#razon_social").val(datos.razon_social);
                $("input#domicilio1").val(datos.direccion);
                $("input#telefono_movil_1").val(datos.telefono);
                $("input:hidden[name=cliente_id]").val(datos.id);
                $("input#email").val(datos.email);
                $('#tipo_cliente').val(String(datos.tipo)).change();
                $('#tipo_cliente').val(datos.tipo).change();
            }

            // Función para manejar clientes existentes y ajustar la vista.
            function manejarClienteExistente(ruc) {
                $("#nuevo, #editar").show();
                $("#guardar, #cancelar, #importar").hide();
                $("input").attr("readonly", true);
                Swal.fire(`El DNI: ${ruc} ya está registrado!`);
            }


        });
    </script>
@stop
