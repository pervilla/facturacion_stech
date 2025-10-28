<x-adminlte-modal id="modalCliente" template="overlayTemplate" title="Nuevo Cliente" icon="fa fa-user" v-centered
static-backdrop>
<div class="overlay" style="display: none;">
    <i class="fas fa-2x fa-sync fa-spin"></i>
</div>
<form class="form-horizontal">
    <input id="nCliente_id" name="ncliente_id" type="hidden">
    <input id="ntipoCli" name="ntipoCli" type="hidden">
    <div class="form-group row">
        <label for="ntipo_cliente" class="col-sm-3 col-form-label">Tipo Cliente:</label>
        <div class="col-sm-9">
            <select class="form-control" name="ntipo_cliente" id="ntipo_cliente" required>
                <option>Seleccionar</option>
                @foreach ($tipo_clientes as $value_tipo_clientes)
                    <option value="{{ $value_tipo_clientes['id'] }}">
                        {{ $value_tipo_clientes['tipo_cliente'] }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="form-group row">
        <label id="lbl_DNI_RUC" for="nruc" class="col-sm-3 col-form-label">RUC/DNI:</label>
        <div class="col-sm-5">
            <input type="text" class="form-control" name="nruc" id="nruc" placeholder="RUC / DNI"
                required>
        </div>
        <div class="col-sm-4">
            <button id="importar" class="btn btn-success"><i class="fa fa-search"></i> Buscar</button>
        </div>
    </div>
    <div class="form-group row">
        <label id="lbl_RAZ_APE" for="nrazon_social" class="col-sm-3 col-form-label">Razón Social</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="nrazon_social" id="nrazon_social"
                placeholder="Razon Social / Nombres" required>
        </div>
    </div>
    <div id="nombres">
        <div class="form-group row d-lg-none">
            <label for="nnombres" class="col-sm-3 col-form-label">Nombres</label>
            <div class="col-sm-9">
                <input type="text" class="form-control" name="nnombres" id="nnombres"
                    placeholder="nombres">
            </div>
        </div>
    </div>
    <div class="form-group row">
        <label for="ndomicilio1" class="col-sm-3 col-form-label">Domicilio:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="ndomicilio1" id="ndomicilio1"
                placeholder="Domicilio">
        </div>
    </div>
    <div class="form-group row">
        <label for="nemail" class="col-sm-3 col-form-label">Email:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="nemail" id="nemail" placeholder="Email">
        </div>
    </div>
    <div class="form-group row d-lg-none">
        <label for="npagina_web" class="col-sm-3 col-form-label">Página web:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="npagina_web" id="npagina_web"
                placeholder="pagina_web">
        </div>
    </div>
    <div class="form-group row d-lg-none">
        <label for="ntelefono_fijo_1" class="col-sm-3 col-form-label">Telefono fijo 1:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="telefono_fijo_1" id="ntelefono_fijo_1"
                placeholder="ntelefono_fijo_1">
        </div>
    </div>
    <div class="form-group row">
        <label for="ntelefono_movil_1" class="col-sm-3 col-form-label">Teléfono Movil:</label>
        <div class="col-sm-9">
            <input type="text" class="form-control" name="ntelefono_movil_1" id="ntelefono_movil_1"
                placeholder="Teléfono Movil">
        </div>
    </div>
</form>
<x-slot name="footerSlot">
    <x-adminlte-button class="mr-auto" theme="success" label="Guardar" id="guardarcliente" />
    <x-adminlte-button theme="danger" label="Cancelar" data-dismiss="modal" />
</x-slot>
</x-adminlte-modal>