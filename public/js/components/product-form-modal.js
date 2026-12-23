/**
 * ProductFormModal - Gestiona el formulario modal para productos
 */
class ProductFormModal {
    /**
     * Constructor de la clase
     * @param {Object} options - Opciones de configuración
     */
    constructor(options = {}) {
        // Opciones por defecto
        this.defaultOptions = {
            onSave: null,         // Callback al guardar
            onCancel: null,       // Callback al cancelar
            modalId: 'productFormModal', // ID del modal
            categorias: [],       // Lista de categorías
            medidas: [],          // Lista de medidas
            saveUrl: ''           // URL para guardar el producto
        };

        // Combinar opciones
        this.options = Object.assign({}, this.defaultOptions, options);

        // Inicializar
        this.init();
    }

    /**
     * Inicializar componentes y variables
     */
    init() {
        // Variables
        this.modal = document.getElementById(this.options.modalId) 
            ? jQuery('#' + this.options.modalId) 
            : null;
            
        if (!this.modal || !this.modal.length) {
            console.error('Modal con ID \'' + this.options.modalId + '\' no encontrado');
            return;
        }
        
        this.unidadCounter = 0;
        this.productData = null;

        // Vincular eventos
        this.bindEvents();
    }

    /**
     * Vincular eventos del formulario
     */
    bindEvents() {
        const self = this;
        
        // Evento para agregar unidad
        jQuery(document).off('click', '#modal_agregar_unidad').on('click', '#modal_agregar_unidad', function() {
            self.agregarUnidad();
        });

        // Eventos para calcular márgenes
        jQuery(document).off('change keyup', '.modal-costo, .modal-precio').on('change keyup', '.modal-costo, .modal-precio', function(e) {
            const counter = jQuery(e.target).closest('.unidad-item').data('counter');
            self.calcularMargen(counter);
        });

        // Evento para eliminar unidad
        jQuery(document).off('click', '.btn-eliminar-unidad-modal').on('click', '.btn-eliminar-unidad-modal', function(e) {
            jQuery(e.target).closest('.unidad-item').remove();
        });

        // Evento para guardar
        jQuery(document).off('click', '#modal_guardar').on('click', '#modal_guardar', function() {
            self.guardarProducto();
        });

        // Inicializar select2 para categorías
        try {
            jQuery('.select2-modal').select2({
                width: '100%',
                placeholder: "Seleccione una opción",
                dropdownParent: this.modal
            });
        } catch (error) {
            console.error('Error al inicializar Select2:', error);
        }
    }

    /**
     * Mostrar el modal
     * @param {Object|string|null} productData - Datos del producto para edición o nombre para crear
     */
    show(productData = null) {
        this.productData = productData;
        this.resetForm();

        if (productData) {
            if (typeof productData === 'object' && productData.prod_id) {
                // Modo edición (se envió un objeto con datos del producto)
                this.cargarProducto(productData);
                jQuery('#modal-form-title').text('Editar Producto: ' + productData.prod_nombre);
            } else if (typeof productData === 'string') {
                // Modo creación rápida (solo nombre)
                jQuery('#modal_descripcion').val(productData);
                jQuery('#modal-form-title').text('Nuevo Producto');
            }
        } else {
            // Modo creación normal
            jQuery('#modal-form-title').text('Nuevo Producto');
        }

        this.modal.modal('show');
    }

    /**
     * Ocultar el modal
     */
    hide() {
        this.modal.modal('hide');
    }

    /**
     * Restablecer el formulario
     */
    resetForm() {
        const formElement = document.getElementById('modal-product-form');
        if (formElement) {
            formElement.reset();
        }
        
        jQuery('#modal_unidades_container').empty();
        this.unidadCounter = 0;
        jQuery('#modal_prod_id').val('');
        jQuery('.select2-modal').val(null).trigger('change');
    }

    /**
     * Cargar datos de un producto existente
     * @param {Object} producto - Datos del producto
     */
    cargarProducto(producto) {
        if (!producto) return;
        
        jQuery('#modal_prod_id').val(producto.prod_id || '');
        jQuery('#modal_descripcion').val(producto.prod_nombre || '');
        jQuery('#modal_categoria').val(producto.prod_categoria_id || '').trigger('change');
        jQuery('#modal_stock').val(producto.prod_stock || 0);
        jQuery('#modal_minimo').val(producto.prod_cantidad_minima || 0);
        jQuery('#modal_estado').val(producto.prod_estado || '');
        jQuery('#modal_rendimiento').val(producto.prod_rendimiento || 1);
        jQuery('#modal_es_insumo').prop('checked', producto.prod_es_insumo == 1);

        // Cargar unidades del producto
        if (producto.unidades && Array.isArray(producto.unidades) && producto.unidades.length > 0) {
            producto.unidades.forEach(unidad => {
                this.agregarUnidad(unidad);
            });
        }
    }

    /**
     * Agregar una nueva unidad al formulario
     * @param {Object|null} unidad - Datos de la unidad para edición
     */
    agregarUnidad(unidad = null) {
        const unidadId = unidad && unidad.medida_id ? unidad.medida_id : '';
        const precio = unidad && unidad.precio ? unidad.precio : '0.00';
        const costo = unidad && unidad.costo ? unidad.costo : '0.00';
        const factor = unidad && unidad.factor_conversion ? unidad.factor_conversion : '1';
        const prodUnidadId = unidad && unidad.prod_unidad_id ? unidad.prod_unidad_id : '';
        
        let medidasOptions = '';
        if (this.options.medidas && Array.isArray(this.options.medidas)) {
            medidasOptions = this.options.medidas.map(function(medida) {
                const selected = unidadId == medida.medida_id ? 'selected' : '';
                return '<option value="' + medida.medida_id + '" ' + selected + '>' +
                    medida.medida_codigo_unidad + ' - ' + medida.medida_nombre +
                '</option>';
            }).join('');
        }
        
        const unidadHtml = 
        '<div class="unidad-item" data-counter="' + this.unidadCounter + '">' +
            '<input type="hidden" name="unidades[' + this.unidadCounter + '][prod_unidad_id]" value="' + prodUnidadId + '">' +
            
            '<div class="row">' +
                '<div class="col-md-5">' +
                    '<div class="form-group">' +
                        '<label>Unidad de Medida</label>' +
                        '<select name="unidades[' + this.unidadCounter + '][medida_id]" class="form-control form-control-sm select2-medida-modal" required>' +
                            '<option value="">Seleccione...</option>' +
                            medidasOptions +
                        '</select>' +
                    '</div>' +
                '</div>' +
                '<div class="col-md-2">' +
                    '<div class="form-group">' +
                        '<label>Factor</label>' +
                        '<input type="number" name="unidades[' + this.unidadCounter + '][factor_conversion]" ' +
                               'class="form-control form-control-sm" min="1" step="1" ' +
                               'value="' + factor + '" required>' +
                    '</div>' +
                '</div>' +
                '<div class="col-md-3">' +
                    '<div class="form-group">' +
                        '<label>Costo</label>' +
                        '<input type="number" name="unidades[' + this.unidadCounter + '][costo]" ' +
                               'class="form-control form-control-sm modal-costo" min="0" step="0.01" ' +
                               'value="' + costo + '" required>' +
                    '</div>' +
                '</div>' +
                '<div class="col-md-3">' +
                    '<div class="form-group">' +
                        '<label>Precio</label>' +
                        '<input type="number" name="unidades[' + this.unidadCounter + '][precio]" ' +
                               'class="form-control form-control-sm modal-precio" min="0" step="0.01" ' +
                               'value="' + precio + '" required>' +
                    '</div>' +
                '</div>' +
                '<div class="col-md-3">' +
                    '<div class="form-group">' +
                        '<label>Margen %</label>' +
                        '<div class="input-group input-group-sm">' +
                            '<input type="number" class="form-control form-control-sm modal-margen" ' +
                                   'readonly value="0">' +
                            '<div class="input-group-append">' +
                                '<span class="input-group-text">%</span>' +
                            '</div>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
                '<div class="col-md-1">' +
                    '<button type="button" class="btn btn-sm btn-danger btn-eliminar-unidad-modal mt-4">' +
                        '<i class="fas fa-trash"></i>' +
                    '</button>' +
                '</div>' +
            '</div>' +
            
            '<div class="row">' +
                '<div class="col-md-12">' +
                    '<div class="progress progress-xs mb-0">' +
                        '<div class="progress-bar bg-success progress-bar-striped modal-margen-bar" ' +
                             'role="progressbar" style="width: 0%"></div>' +
                    '</div>' +
                    '<small class="text-muted modal-margen-text">Margen: 0% (S/.0.00)</small>' +
                '</div>' +
            '</div>' +
        '</div>';
        
        jQuery('#modal_unidades_container').append(unidadHtml);
        
        // Inicializar select2 para esta unidad
        try {
            jQuery('[name="unidades[' + this.unidadCounter + '][medida_id]"]').select2({
                width: '100%',
                placeholder: "Seleccione una unidad",
                allowClear: true,
                dropdownParent: this.modal
            });
        } catch (error) {
            console.error('Error al inicializar Select2 para unidad:', error);
        }
        
        // Calcular margen inicial si hay datos
        if (unidad) {
            this.calcularMargen(this.unidadCounter);
        }
        
        this.unidadCounter++;
    }

    /**
     * Calcular el margen para una unidad
     * @param {number} counter - Índice de la unidad
     */
    calcularMargen(counter) {
        if (isNaN(counter)) {
            console.error('Contador inválido para calcular margen:', counter);
            return;
        }
        
        const costoInput = jQuery('[name="unidades[' + counter + '][costo]"]');
        const precioInput = jQuery('[name="unidades[' + counter + '][precio]"]');
        
        if (!costoInput.length || !precioInput.length) {
            console.error('No se encontraron los campos para calcular el margen');
            return;
        }
        
        const costo = parseFloat(costoInput.val()) || 0;
        const precio = parseFloat(precioInput.val()) || 0;
        
        let margen = 0;
        let ganancia = 0;
        
        if (costo > 0) {
            ganancia = precio - costo;
            margen = (ganancia / costo) * 100;
        }
        
        // Actualizar campos
        const margenBar = jQuery('.unidad-item[data-counter="' + counter + '"] .modal-margen-bar');
        const margenInput = jQuery('.unidad-item[data-counter="' + counter + '"] .modal-margen');
        const margenText = jQuery('.unidad-item[data-counter="' + counter + '"] .modal-margen-text');
        
        if (margenInput.length) {
            margenInput.val(margen.toFixed(2));
        }
        
        if (margenBar.length) {
            margenBar.css('width', Math.min(margen, 100) + '%');
            
            // Colores según margen
            margenBar.removeClass('bg-success bg-warning bg-danger');
            if (margen < 20) {
                margenBar.addClass('bg-danger');
            } else if (margen < 40) {
                margenBar.addClass('bg-warning');
            } else {
                margenBar.addClass('bg-success');
            }
        }
        
        if (margenText.length) {
            margenText.text('Margen: ' + margen.toFixed(2) + '% (S/.' + ganancia.toFixed(2) + ')');
        }
    }

    /**
     * Guardar el producto
     * @returns {Promise<void>}
     */
    async guardarProducto() {
        // Validar formulario
        if (!jQuery('#modal_descripcion').val()) {
            if (window.toastr) {
                toastr.error('La descripción del producto es requerida');
            } else {
                alert('La descripción del producto es requerida');
            }
            return;
        }
        
        if (!jQuery('#modal_categoria').val()) {
            if (window.toastr) {
                toastr.error('Debe seleccionar una categoría');
            } else {
                alert('Debe seleccionar una categoría');
            }
            return;
        }
        
        // Validar que al menos haya una unidad
        if (jQuery('.unidad-item').length === 0) {
            if (window.toastr) {
                toastr.error('Debe agregar al menos una unidad de medida');
            } else {
                alert('Debe agregar al menos una unidad de medida');
            }
            return;
        }
        
        // Validar que todas las unidades tengan medida seleccionada
        let unidadesValidas = true;
        jQuery('.select2-medida-modal').each(function() {
            if (!jQuery(this).val()) {
                unidadesValidas = false;
                return false;
            }
        });
        
        if (!unidadesValidas) {
            if (window.toastr) {
                toastr.error('Todas las unidades deben tener una medida seleccionada');
            } else {
                alert('Todas las unidades deben tener una medida seleccionada');
            }
            return;
        }
        
        const formElement = document.getElementById('modal-product-form');
        if (!formElement) {
            console.error('Formulario no encontrado');
            return;
        }
        
        const formData = new FormData(formElement);
        const saveButton = jQuery('#modal_guardar');
        
        try {
            saveButton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
            
            const response = await jQuery.ajax({
                url: this.options.saveUrl,
                method: 'POST',
                data: formData,
                processData: false,
                contentType: false
            });
            
            if (response && response.success) {
                if (window.toastr) {
                    toastr.success('Producto guardado correctamente');
                } else {
                    alert('Producto guardado correctamente');
                }
                this.hide();
                
                // Ejecutar callback si existe
                if (typeof this.options.onSave === 'function') {
                    this.options.onSave(response.product);
                }

                // Evento global para que otras vistas se enteren
                jQuery(document).trigger('productCreated.productFormModal', [response.product]);
            } else {
                const errorMessage = response && response.message ? response.message : 'Error al guardar el producto';
                if (window.toastr) {
                    toastr.error(errorMessage);
                } else {
                    alert(errorMessage);
                }
            }
        } catch (error) {
            let errorMsg = 'Error en la conexión';
            if (error.responseJSON && error.responseJSON.errors) {
                errorMsg = '';
                Object.values(error.responseJSON.errors).forEach(function(value) {
                    errorMsg += value + '\n';
                });
            }
            
            if (window.toastr) {
                toastr.error(errorMsg);
            } else {
                alert(errorMsg);
            }
            console.error('Error al guardar producto:', error);
        } finally {
            saveButton.prop('disabled', false).html('<i class="fas fa-save"></i> Guardar');
        }
    }
}

// Exportar la clase para su uso global
if (typeof window !== 'undefined') {
    window.ProductFormModal = ProductFormModal;
}

// Permitir uso con módulos
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ProductFormModal;
}