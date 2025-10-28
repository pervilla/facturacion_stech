<div class="modal fade" id="uploadModal" style="display: none;" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content bg-primary">
            <div class="overlay" style="display: none;">
                <i class="fas fa-2x fa-sync fa-spin"></i>
            </div>
            <div class="modal-header">
                <h4 class="modal-title">Importar Factura/Boleta de SUNAT</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">×</span>
                </button>
            </div>
            <div class="modal-body">

                <form id="uploadForm" action="{{ url('admin/importar/procesarFactura') }}" method="post" enctype="multipart/form-data">
                    <input type="file" name="factura_html" required>
                    <button type="submit">Procesar Factura</button>
                </form>
            </div>
        </div>
        <!-- /.modal-content -->
    </div>
</div>