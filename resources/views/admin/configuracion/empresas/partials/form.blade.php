<div class="row">
    <div class="col-md-6">
        <div class="card card-outline card-primary shadow-sm">
            <div class="card-header">
                <h3 class="card-title text-bold">Información Legal y Comercial</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Nombre de la Empresa / Sede *</label>
                    <input type="text" name="empresa" class="form-control"
                        value="{{ old('empresa', $empresa->empresa ?? '') }}" required placeholder="Ej: SEDE LIMA SUR">
                </div>
                <div class="form-group">
                    <label>Razón Social / Nombre Comercial *</label>
                    <input type="text" name="nombre_comercial" class="form-control"
                        value="{{ old('nombre_comercial', $empresa->nombre_comercial ?? '') }}" required>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>RUC *</label>
                        <input type="text" name="ruc" class="form-control"
                            value="{{ old('ruc', $empresa->ruc ?? '') }}" required maxlength="11">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Código Local (SUNAT)</label>
                        <input type="text" name="codlocal" class="form-control"
                            value="{{ old('codlocal', $empresa->codlocal ?? '0000') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label>Domicilio Fiscal</label>
                    <input type="text" name="domicilio_fiscal" class="form-control"
                        value="{{ old('domicilio_fiscal', $empresa->domicilio_fiscal ?? '') }}">
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Departamento</label>
                        <input type="text" name="departamento" class="form-control"
                            value="{{ old('departamento', $empresa->departamento ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Provincia</label>
                        <input type="text" name="provincia" class="form-control"
                            value="{{ old('provincia', $empresa->provincia ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Distrito</label>
                        <input type="text" name="distrito" class="form-control"
                            value="{{ old('distrito', $empresa->distrito ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Ubicación / Urbanización</label>
                        <input type="text" name="urbanizacion" class="form-control"
                            value="{{ old('urbanizacion', $empresa->urbanizacion ?? '') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card card-outline card-danger shadow-sm">
            <div class="card-header">
                <h3 class="card-title text-bold">Credenciales SUNAT y Facturación</h3>
            </div>
            <div class="card-body">
                <div class="form-group">
                    <label>Servicio Facturación *</label>
                    <select name="service" class="form-control" required>
                        <option value="FE_BETA"
                            {{ old('service', $empresa->service ?? '') == 'FE_BETA' ? 'selected' : '' }}>PRUEBAS (BETA)
                        </option>
                        <option value="FE_PRODUCCION"
                            {{ old('service', $empresa->service ?? '') == 'FE_PRODUCCION' ? 'selected' : '' }}>
                            PRODUCCIÓN (EN VIVO)</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Usuario SOL (RUC+USER)</label>
                        <input type="text" name="user_sunat" class="form-control"
                            value="{{ old('user_sunat', $empresa->user_sunat ?? '') }}"
                            placeholder="20123456789MODDATOS">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Clave SOL</label>
                        <input type="password" name="pwd_sunat" class="form-control"
                            value="{{ old('pwd_sunat', $empresa->pwd_sunat ?? '') }}">
                    </div>
                </div>
                <div class="form-group">
                    <label>Nombre de Certificado (.p12 / .pfx)</label>
                    <input type="text" name="certificate" class="form-control"
                        value="{{ old('certificate', $empresa->certificate ?? '') }}" placeholder="certificado.pfx">
                </div>

                <hr>
                <div class="form-group">
                    <label>Logo de la Sede</label>
                    <div class="d-flex align-items-center mb-2">
                        <img id="logo_preview" src="{{ asset('images/' . ($empresa->foto ?? 'default.png')) }}"
                            height="60" class="mr-3 border rounded p-1">
                        <x-adminlte-button label="Subir Nuevo Logo" data-toggle="modal" data-target="#modalLogo"
                            theme="teal" btn-sm />
                        <input type="hidden" id="foto" name="foto"
                            value="{{ old('foto', $empresa->foto ?? 'default.png') }}">
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-6 form-group">
                        <label>Contacto (Teléfono)</label>
                        <input type="text" name="telefono_movil" class="form-control"
                            value="{{ old('telefono_movil', $empresa->telefono_movil ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Correo Notificaciones</label>
                        <input type="email" name="correo" class="form-control"
                            value="{{ old('correo', $empresa->correo ?? '') }}">
                    </div>
                </div>
                <div class="form-group mt-2">
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="activoSwitch" name="activo"
                            value="1" {{ old('activo', $empresa->activo ?? '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label" for="activoSwitch">Unidad de Negocio Activa</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
