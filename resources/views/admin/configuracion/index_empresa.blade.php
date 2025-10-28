@extends('adminlte::page')
@section('title', 'Empresa')

@section('content_header')<br />
@stop
@section('content')

    <div class="container">
        <h2>Editar Empresa</h2>

        <!-- Mostrar errores de validación -->
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Formulario para editar la empresa -->
        <form action="{{ route('empresa.update', $empresa->id) }}" method="POST">
            @csrf
            @method('PUT')

            <!-- Campo Empresa -->
            <div class="mb-3">
                <label for="empresa" class="form-label">Empresa</label>
                <input type="text" class="form-control" id="empresa" name="empresa"
                    value="{{ old('empresa', $empresa->empresa) }}" required>
            </div>

            <!-- Campo Nombre Comercial -->
            <div class="mb-3">
                <label for="nombre_comercial" class="form-label">Nombre Comercial</label>
                <input type="text" class="form-control" id="nombre_comercial" name="nombre_comercial"
                    value="{{ old('nombre_comercial', $empresa->nombre_comercial) }}" required>
            </div>

            <!-- Campo Descripción -->
            <div class="mb-3">
                <label for="descripcion1" class="form-label">Descripción</label>
                <input type="text" class="form-control" id="descripcion1" name="descripcion1"
                    value="{{ old('descripcion1', $empresa->descripcion1) }}">
            </div>

            <!-- Campo RUC -->
            <div class="mb-3">
                <label for="ruc" class="form-label">RUC</label>
                <input type="text" class="form-control" id="ruc" name="ruc"
                    value="{{ old('ruc', $empresa->ruc) }}" required>
            </div>
            <!-- Otros Campos: Ubigeo, Departamento, Provincia, Distrito -->
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="departamento" class="form-label">Departamento</label>
                    <input type="text" class="form-control" id="departamento" name="departamento"
                        value="{{ old('departamento', $empresa->departamento) }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="provincia" class="form-label">Provincia</label>
                    <input type="text" class="form-control" id="provincia" name="provincia"
                        value="{{ old('provincia', $empresa->provincia) }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="distrito" class="form-label">Distrito</label>
                    <input type="text" class="form-control" id="distrito" name="distrito"
                        value="{{ old('distrito', $empresa->distrito) }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="urbanizacion" class="form-label">Urbanizacion</label>
                    <input type="text" class="form-control" id="urbanizacion" name="urbanizacion"
                        value="{{ old('urbanizacion', $empresa->urbanizacion) }}">
                </div>
            </div>
            <!-- Campo Domicilio Fiscal -->
            <div class="mb-3">
                <label for="domicilio_fiscal" class="form-label">Domicilio Fiscal</label>
                <input type="text" class="form-control" id="domicilio_fiscal" name="domicilio_fiscal"
                    value="{{ old('domicilio_fiscal', $empresa->domicilio_fiscal) }}">
            </div>

            <!-- Otros Campos -->
            <div class="row">
                <div class="col-md-3 mb-3">
                    <label for="ubigeo" class="form-label">Ubigeo</label>
                    <input type="text" class="form-control" id="ubigeo" name="ubigeo"
                        value="{{ old('ubigeo', $empresa->ubigeo) }}">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="codlocal" class="form-label">Codigo Local:</label>
                    <input type="text" class="form-control" name="codlocal" id="codlocal"
                        value="{{ $empresa->codlocal }}" placeholder="Codigo de local">
                </div>
            </div>

            <!-- Teléfonos -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="telefono_fijo" class="form-label">Teléfono Fijo</label>
                    <input type="text" class="form-control" id="telefono_fijo" name="telefono_fijo"
                        value="{{ old('telefono_fijo', $empresa->telefono_fijo) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="telefono_movil" class="form-label">Teléfono Móvil</label>
                    <input type="text" class="form-control" id="telefono_movil" name="telefono_movil"
                        value="{{ old('telefono_movil', $empresa->telefono_movil) }}">
                </div>
            </div>

            <!-- Campo Correo -->
            <div class="mb-3">
                <label for="correo" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="correo" name="correo"
                    value="{{ old('correo', $empresa->correo) }}">
            </div>

            <div class="row mb-3">
                <label for="log" class="form-label">Logo</label>
                <div class="col-sm-6">
                    <?php $foto = '/images/' . $empresa->foto; ?>
                    <img id="logo_emp" height="55px" src="{{ URL::asset($foto) }}" alt="">
                    <input type="hidden" id="foto" name="foto"
                    value="{{ old('foto', $empresa->foto) }}">
                </div>
                <div class="col-sm-3">
                    <x-adminlte-button label="Cambiar" data-toggle="modal" data-target="#modalCustom" class="bg-teal" />
                </div>
            </div>

            <!-- Certificado -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="certificado" class="form-label">Certificado</label>
                    <input type="text" class="form-control" name="certificate" id="certificate"
                        value="{{ old('certificate', $empresa->certificate) }}">
                </div>
                <!-- Campo Service (enum) -->
                <div class="col-md-6 mb-3">
                    <label for="service" class="form-label">Service</label>
                    <select class="form-control" id="service" name="service" required>
                        <option value="FE_PRODUCCION"
                            {{ old('service', $empresa->service) == 'FE_PRODUCCION' ? 'selected' : '' }}>FE_PRODUCCION
                        </option>
                        <option value="FE_BETA" {{ old('service', $empresa->service) == 'FE_BETA' ? 'selected' : '' }}>
                            FE_BETA
                        </option>
                    </select>
                </div>
            </div>


            <!-- SUnat -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="usuario" class="form-label">Usuario</label>
                    <input type="text" class="form-control" name="user_sunat" id="user_sunat"
                        value="{{ old('user_sunat', $empresa->user_sunat) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label for="clave" class="form-label">Clave</label>
                    <input type="text" class="form-control" name="pwd_sunat" id="pwd_sunat"
                        value="{{ old('pwd_sunat', $empresa->pwd_sunat) }}">
                </div>
            </div>


            <!-- Campo Activo -->
            <div class="mb-3">
                <div class="col-md-6 mb-3">
                    <label for="activo" class="form-label">Activo</label>
                    <input type="text" class="form-control" id="activo" name="activo"
                        value="{{ old('activo', $empresa->activo) }}">
                </div>
            </div>

            <!-- Botón de enviar -->
            <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </form>

        {{-- Custom --}}
        <x-adminlte-modal id="modalCustom" title="Logo" size="lg" theme="teal" icon="fa fa-file-picture-o"
            v-centered static-backdrop scrollable>
            <div style="height:auto;">

                <div class="row">
                    <div class="col-md-1">
                    </div>
                    <div class="col-md-10">
                        <form action="{{ route('empresa.store.image') }}" method="post" enctype="multipart/form-data"
                            id="image-upload" class="dropzone">
                            @csrf
                            <div></div>
                        </form>
                    </div>
                    <div class="col-md-1">
                    </div>
                </div>
            </div>
            <x-slot name="footerSlot">
                <x-adminlte-button theme="danger" label="Cerrar" data-dismiss="modal" />
            </x-slot>
        </x-adminlte-modal>
        <!-- /.container-fluid -->
    </div>
    <!-- /.content -->
@stop

@section('css')
    <!--link rel="stylesheet" href="/css/admin_custom.css"-->
@stop
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Toastr', true)
@section('plugins.Dropzone', true)

@section('js')
    <script type="text/javascript">
        Dropzone.autoDiscover = false;

        var dropzone = new Dropzone('#image-upload', {
            thumbnailWidth: 200,
            maxFilesize: 1,
            acceptedFiles: ".jpeg,.jpg,.png,.gif",
            maxFiles: 1,
            init: function() {
                this.on("maxfilesexceeded", function(file) {
                    this.removeAllFiles();
                    this.addFile(file);
                });
            },
            success: function(file, response) {
                $('img').attr('src', '/images/' + response['success']);
                $('#foto').val(response['success']);
            },
        });
    </script>
@stop
