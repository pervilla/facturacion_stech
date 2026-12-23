<div class="modal fade" id="productFormModal" tabindex="-1" role="dialog" aria-labelledby="productFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary">
                <h5 class="modal-title" id="productFormModalLabel">
                    <i class="fas fa-box"></i> <span id="modal-form-title">Nuevo Producto</span>
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="modal-product-form">
                    <input type="hidden" name="prod_id" id="modal_prod_id">
                    
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="modal_descripcion">Descripción</label>
                                <div class="input-group input-group-sm">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fas fa-cubes"></i></span>
                                    </div>
                                    <input type="text" class="form-control" name="descripcion" id="modal_descripcion" placeholder="Nombre del producto" required>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_categoria">Categoría</label>
                                <select class="form-control form-control-sm select2-modal" name="categoria" id="modal_categoria" required>
                                    <option value="">Seleccione una categoría...</option>
                                    @foreach($categorias as $categoria)
                                        <option value="{{ $categoria->cat_id }}">{{ $categoria->cat_nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="modal_rendimiento">Rendimiento (insumos)</label>
                                <input type="number" class="form-control form-control-sm" name="rendimiento" id="modal_rendimiento" step="0.0001" min="0.0001" max="1000" value="1">
                                <small class="text-muted">1 = 100%, 0.85 = 85% aprovechable</small>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="modal_stock">Stock</label>
                                <input type="number" class="form-control form-control-sm" name="stock" id="modal_stock" min="0" value="0" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="modal_minimo">Mínimo</label>
                                <input type="number" class="form-control form-control-sm" name="minimo" id="modal_minimo" min="0" value="0" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label for="modal_estado">Estado</label>
                                <select class="form-control form-control-sm" name="estado" id="modal_estado" required>
                                    <option value="1">Habilitado</option>
                                    <option value="0">Deshabilitado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group form-check" style="padding-top: 30px;">
                                <input type="checkbox" class="form-check-input" name="es_insumo" id="modal_es_insumo">
                                <label class="form-check-label" for="modal_es_insumo">Es insumo</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card card-primary card-outline mt-3">
                        <div class="card-header">
                            <h3 class="card-title">Unidades y Precios</h3>
                            <div class="card-tools">
                                <button type="button" id="modal_agregar_unidad" class="btn btn-sm btn-success">
                                    <i class="fas fa-plus"></i> Agregar
                                </button>
                            </div>
                        </div>
                        <div class="card-body p-2" id="modal_unidades_container">
                            <!-- Unidades se agregarán aquí dinámicamente -->
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">
                    <i class="fas fa-times"></i> Cancelar
                </button>
                <button type="button" id="modal_guardar" class="btn btn-primary btn-sm">
                    <i class="fas fa-save"></i> Guardar
                </button>
            </div>
        </div>
    </div>
</div>