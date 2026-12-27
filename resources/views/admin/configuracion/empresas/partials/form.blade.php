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
                <div class="form-group">
                    <label>IGV de la empresa (%)</label>
                    <input type="number" name="igv_porcentaje" class="form-control" step="0.01" min="0" max="100"
                        value="{{ old('igv_porcentaje', $empresa->igv_porcentaje ?? 18) }}">
                    <small class="text-muted">Usar 18 para empresas gravadas; 0 para exoneradas.</small>
                </div>
                <hr>
                <h5 class="text-primary mt-3">Datos de transporte para guía electrónica</h5>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Placa del vehículo</label>
                        <input type="text" name="transporte_placa" class="form-control"
                            value="{{ old('transporte_placa', $empresa->transporte_placa ?? '') }}" placeholder="ABC-123">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Tipo documento chofer</label>
                        <select name="transporte_chofer_tipo_doc" class="form-control">
                            <option value="1" {{ old('transporte_chofer_tipo_doc', $empresa->transporte_chofer_tipo_doc ?? '1') == '1' ? 'selected' : '' }}>DNI</option>
                            <option value="4" {{ old('transporte_chofer_tipo_doc', $empresa->transporte_chofer_tipo_doc ?? '1') == '4' ? 'selected' : '' }}>Carnet de extranjería</option>
                            <option value="7" {{ old('transporte_chofer_tipo_doc', $empresa->transporte_chofer_tipo_doc ?? '1') == '7' ? 'selected' : '' }}>Pasaporte</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Documento chofer</label>
                        <input type="text" name="transporte_chofer_doc" class="form-control"
                            value="{{ old('transporte_chofer_doc', $empresa->transporte_chofer_doc ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nombres chofer</label>
                        <input type="text" name="transporte_chofer_nombres" class="form-control"
                            value="{{ old('transporte_chofer_nombres', $empresa->transporte_chofer_nombres ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Apellidos chofer</label>
                        <input type="text" name="transporte_chofer_apellidos" class="form-control"
                            value="{{ old('transporte_chofer_apellidos', $empresa->transporte_chofer_apellidos ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Licencia de conducir</label>
                        <input type="text" name="transporte_chofer_licencia" class="form-control"
                            value="{{ old('transporte_chofer_licencia', $empresa->transporte_chofer_licencia ?? '') }}">
                    </div>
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
                <h5 class="text-primary mt-3">Configuración SUNAT API — Facturación / SIRE / CPE</h5>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>SUNAT Client ID (SIRE/CPE)</label>
                        <input type="text" name="sunat_client_id" class="form-control"
                            value="{{ old('sunat_client_id', $empresa->sunat_client_id ?? '') }}" placeholder="Ej: d8821652-...">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>SUNAT Client Secret (SIRE/CPE)</label>
                        <input type="text" name="sunat_client_secret" class="form-control"
                            value="{{ old('sunat_client_secret', $empresa->sunat_client_secret ?? '') }}" placeholder="Ej: C2J9D1...">
                    </div>
                </div>
                <h5 class="text-primary mt-2">Configuración SUNAT API — GRE (Guía de Remisión Electrónica)</h5>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>SUNAT Client ID (GRE)</label>
                        <input type="text" name="sunat_gre_client_id" class="form-control"
                            value="{{ old('sunat_gre_client_id', $empresa->sunat_gre_client_id ?? '') }}"
                            placeholder="Credencial generada en SOL → GRE → Credenciales API SUNAT">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>SUNAT Client Secret (GRE)</label>
                        <input type="text" name="sunat_gre_client_secret" class="form-control"
                            value="{{ old('sunat_gre_client_secret', $empresa->sunat_gre_client_secret ?? '') }}"
                            placeholder="Clave de la credencial GRE">
                    </div>
                </div>
                <small class="text-muted d-block mb-3">
                    Si las credenciales GRE se dejan vacías, la Guía de Remisión Electrónica usará las credenciales de Facturación / SIRE / CPE.
                </small>

                <hr>
                <h5 class="text-danger mt-3">Configuración Factiliza</h5>
                <div class="form-group">
                    <label>URL API Factiliza</label>
                    <input type="text" name="factiliza_api_url" class="form-control"
                        value="{{ old('factiliza_api_url', $empresa->factiliza_api_url ?? 'https://api.factiliza.com/v1/sunat/json') }}">
                </div>
                <div class="form-group">
                    <label>Bearer Token JWT Factiliza</label>
                    <textarea name="factiliza_bearer_token" class="form-control" rows="2" placeholder="eyJhbGciOiJIUzI1Ni... (Token largo)">{{ old('factiliza_bearer_token', $empresa->factiliza_bearer_token ?? '') }}</textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Usuario Factiliza</label>
                        <input type="text" name="factiliza_usuario" class="form-control"
                            value="{{ old('factiliza_usuario', $empresa->factiliza_usuario ?? '') }}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Password Factiliza</label>
                        <input type="password" name="factiliza_password" class="form-control"
                            value="{{ old('factiliza_password', $empresa->factiliza_password ?? '') }}">
                    </div>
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
                <div class="form-group mt-2">
                    <div class="custom-control custom-switch">
                        <input type="hidden" name="pos_autorizacion_precio" value="0">
                        <input type="checkbox" class="custom-control-input" id="posAutorizacionSwitch"
                            name="pos_autorizacion_precio" value="1"
                            {{ old('pos_autorizacion_precio', $empresa->pos_autorizacion_precio ?? '1') == '1' ? 'checked' : '' }}>
                        <label class="custom-control-label" for="posAutorizacionSwitch">Requerir Autorización de Precios
                            en POS</label>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
