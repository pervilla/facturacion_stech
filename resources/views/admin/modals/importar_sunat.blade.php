{{-- Custom Modal --}}
<x-adminlte-modal id="importarSunatModal" title="Importar Comprobantes desde la SUNAT" size="lg" theme="primary" 
    icon="fas fa-file" v-centered static-backdrop scrollable>
    
    {{-- Overlay --}}
    <div class="overlay" style="display: none;">
        <i class="fas fa-2x fa-sync fa-spin"></i>
    </div>
    
    {{-- Modal Body --}}
    <div class="modal-body">
        <!-- Filtros de búsqueda -->
        <div class="card card-outline card-primary mb-3">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de Importación</h3>
            </div>
            <div class="card-body">
                <!-- Fila 1: Códigos -->
                <div class="row mb-3">
                    <div class="col-md-6">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-primary text-white">Estado</span>
                            </div>
                            <input type="text" class="form-control" id="codEstado" name="codEstado" value="0" disabled>
                            <div class="input-group-append">
                                <span class="input-group-text bg-light" data-toggle="tooltip" title="Código de estado">
                                    <i class="fas fa-info-circle"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-primary text-white">Tipo Documento</span>
                            </div>
                            <select class="form-control" id="codDocIde" name="codDocIde">
                                <option value="01">01 - Factura</option>
                                <option value="03">03 - Boleta</option>
                                <option value="07">07 - Nota de Crédito</option>
                                <option value="08">08 - Nota de Débito</option>
                            </select>
                            <div class="input-group-append">
                                <span class="input-group-text bg-light" data-toggle="tooltip" title="Tipo de comprobante a descargar">
                                    <i class="fas fa-info-circle"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>              
                
                
                <!-- Fila 3: DateRangePicker -->
                <div class="row">
                    <div class="col-md-12">
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-primary text-white"><i class="fas fa-calendar-alt"></i></span>
                            </div>
                            <div id="reportrange2" class="form-control">
                                <i class="fa fa-calendar"></i>
                                <span></span> <i class="fa fa-caret-down"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Información adicional -->
        <div class="alert alert-info">
            <div class="d-flex">
                <div class="mr-2">
                    <i class="fas fa-info-circle fa-2x"></i>
                </div>
                <div>
                    <h5><strong>Información importante</strong></h5>
                    <p class="mb-1">Se importarán los comprobantes electrónicos del periodo y tipo seleccionado desde la plataforma de SUNAT.</p>
                    <p class="mb-0"><strong>Tipos disponibles:</strong> Facturas, Boletas, Notas de Crédito y Notas de Débito.</p>
                </div>
            </div>
        </div>
    </div>
    
    {{-- Footer --}}
    <x-slot name="footerSlot">
        <button class="btn btn-success" id="bimpsunat" type="button">
            <i class="fas fa-download mr-1"></i> Importar Comprobantes
        </button>
        <x-adminlte-button theme="secondary" icon="fas fa-times" label="Cerrar" data-dismiss="modal"/>
    </x-slot>
</x-adminlte-modal>