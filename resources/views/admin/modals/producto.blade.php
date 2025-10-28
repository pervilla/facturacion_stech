<div class="modal fade" id="modal-producto" data-keyboard="false" style="display: none;" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div class="input-group input-group-sm mb-12">
                    <div class="input-group-prepend">
                        <button type="button" class="btn btn-primary">Producto </button>
                    </div>
                    <input type="text" class="form-control" id="busqueda" autocomplete="off" placeholder="Producto (Use '%' para caracter o palabra desconocida)">

                    <span class="input-group-append">
                        <button type="button" id="buscar" name="buscar" class="btn btn-primary"><i class="fa fa-search"> </i> Buscar</button>
                    </span>
                </div>
                <input type="hidden" id="imp_ruc_f" name="imp_ruc_f">
                <input type="hidden" id="imp_cod" name="imp_cod">

            </div>
            <div style="margin-left:5px;margin-right:5px;" class="card-body p-0">
                <table id="buscador_productos" class="display compact nowrap dataTable no-footer dtr-inline collapsed table-bordered table-striped" style="width: 100%; background-color:white;">
                    <thead>
                        <tr>
                            <th>Codigo</th>
                            <th>Productos</th>
                            <th>Und</th>
                            <th>Pqt</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <div class="modal-footer justify-content-between">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>