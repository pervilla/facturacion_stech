@props([
    'modalId' => 'entidadModal',
    'formId' => 'entidadForm',
    'submitButtonId' => 'guardarEntidadModal',
    'searchButtonId' => 'importar_modal',
    'title' => 'Agregar/Editar Cliente',
    'focusEsCliente' => true,
    'showEsProveedor' => false
])
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" role="dialog" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="{{ $modalId }}Label">{{ $title }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="{{ $formId }}" class="form-horizontal text-sm">
                    @csrf
                    <input id="entidad_id_modal" name="entidad_id" type="hidden">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="tipo_cliente_modal">Tipo Persona <span class="text-danger">*</span>:</label>
                                <select class="form-control form-control-sm" name="tipo_cliente_id" id="tipo_cliente_modal" required>
                                    <option value="">Seleccionar...</option>
                                    @foreach ($tipo_clientes as $tipo)
                                        <option value="{{ $tipo->id }}">{{ $tipo->tipo_cliente }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label id="lbl_DNI_RUC_modal" for="ruc_modal">RUC/DNI <span class="text-danger">*</span>:</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" name="ruc" id="ruc_modal" placeholder="RUC / DNI" required>
                                    <div class="input-group-append">
                                        <button type="button" id="{{$searchButtonId}}" class="btn btn-info btn-flat"><i class="fa fa-search"></i> Buscar</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label id="lbl_RAZ_APE_modal" for="razon_social_modal">Razón Social/Nombres <span class="text-danger">*</span>:</label>
                        <input type="text" class="form-control form-control-sm" name="razon_social" id="razon_social_modal" placeholder="Razón Social / Nombres Completos" required>
                    </div>

                    <div class="form-group">
                        <label for="nombre_comercial_modal">Nombre Comercial:</label>
                        <input type="text" class="form-control form-control-sm" name="nombre_comercial" id="nombre_comercial_modal" placeholder="Nombre Comercial (Opcional)">
                    </div>

                    <div class="form-group">
                        <label for="direccion_modal">Dirección:</label>
                        <input type="text" class="form-control form-control-sm" name="direccion" id="direccion_modal" placeholder="Dirección Completa">
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="telefono_modal">Teléfono:</label>
                                <input type="text" class="form-control form-control-sm" name="telefono" id="telefono_modal" placeholder="Número de Teléfono">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="email_modal">Email:</label>
                                <input type="email" class="form-control form-control-sm" name="email" id="email_modal" placeholder="correo@ejemplo.com">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="pagina_web_modal">Página Web:</label>
                                <input type="url" class="form-control form-control-sm" name="pagina_web" id="pagina_web_modal" placeholder="https://www.ejemplo.com">
                            </div>
                        </div>
                         <div class="col-md-6">
                            <div class="form-group">
                                <label for="grupo_cliente_id_modal">Grupo:</label>
                                <select class="form-control form-control-sm" name="grupo_cliente_id" id="grupo_cliente_id_modal">
                                    <option value="">Sin Grupo</option>
                                    @foreach ($grupos_clientes as $grupo)
                                        <option value="{{ $grupo->id }}">{{ $grupo->nombre_grupo }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Clasificación de Entidad <span class="text-danger">*</span>:</label>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="es_cliente" id="es_cliente_modal" value="1" 
                                {{ $focusEsCliente ? 'checked' : '' }}>
                            <label class="form-check-label" for="es_cliente_modal">Es Cliente</label>
                        </div>
                        @if($showEsProveedor)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="es_proveedor" id="es_proveedor_modal" value="1">
                            <label class="form-check-label" for="es_proveedor_modal">Es Proveedor</label>
                        </div>
                        @endif
                        <small id="clasificacionHelp" class="form-text text-muted"></small>
                    </div>
                    <p><small class="text-danger">* Campos obligatorios</small></p>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                <button type="button" id="{{ $submitButtonId }}" class="btn btn-primary">Guardar Cambios</button>
            </div>
        </div>
    </div>
</div>