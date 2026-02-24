// Configuración global
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN':  window.entidadesConfig.csrfToken
    }
});

// Variables globales
let dtable;

$(document).ready(function() {
    inicializarDataTable();
    inicializarEventos();
});

function inicializarDataTable() {
    dtable = $('#tabla_entidades').DataTable({
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: window.entidadesConfig.routes.list,
            type: "POST",
            data: function(d) {
                d.tipo = new URLSearchParams(window.location.search).get('tipo') || 'clientes';
            }
        },
        columns: [
            { data: 'id', name: 'id' },
            { data: 'tipo_cliente.tipo_cliente', name: 'tipoCliente.tipo_cliente', defaultContent: 'N/A' },
            { data: 'ruc', name: 'ruc' },
            { data: 'razon_social', name: 'razon_social' },
            { data: 'telefono', name: 'telefono', defaultContent: '-' },
            { data: 'email', name: 'email', defaultContent: '-' },
            { 
                data: 'es_cliente', 
                name: 'es_cliente', 
                render: function(data) { 
                    return data ? '<span class="badge badge-success">Sí</span>' : '<span class="badge badge-secondary">No</span>'; 
                } 
            },
            { 
                data: 'es_proveedor', 
                name: 'es_proveedor', 
                render: function(data) { 
                    return data ? '<span class="badge badge-info">Sí</span>' : '<span class="badge badge-secondary">No</span>'; 
                } 
            },
            { 
                data: 'action', 
                name: 'action', 
                orderable: false, 
                searchable: false, 
                render: function(data, type, row) {
                    let actions = `
                        <button class="btn btn-xs btn-warning btn-editar-entidad" data-id="${row.id}">
                            <i class="fas fa-edit"></i> Editar
                        </button>`;
                    
                    if (window.entidadesConfig.can_delete) {
                        actions += `
                        <button class="btn btn-xs btn-danger btn-eliminar-entidad" data-id="${row.id}">
                            <i class="fas fa-trash"></i> Eliminar
                        </button>`;
                    }
                    
                    return actions;
                }
            }
        ],
        language: {
            url: '//cdn.datatables.net/plug-ins/1.10.21/i18n/Spanish.json'
        },
        initComplete: function() {
            actualizarTitulo();
        }
    });
}

function inicializarEventos() {
    // Abrir modal para nueva entidad
    $('#btnAbrirModalNuevo').on('click', abrirModalNuevo);

    // Abrir modal para editar entidad desde la tabla
    $('#tabla_entidades').on('click', '.btn-editar-entidad', function() {
        abrirModalEditar($(this).data('id'));
    });

    // Eliminar entidad
    $('#tabla_entidades').on('click', '.btn-eliminar-entidad', function() {
        eliminarEntidad($(this).data('id'));
    });

    // Buscar en SUNAT/RENIEC
    $('#importar_modal').on('click', buscarDocumento);

    // Guardar entidad
    $('#guardarEntidadModal').on('click', guardarEntidad);

    // Cambiar etiquetas según tipo de persona
    $('#tipo_cliente_modal').on('change', function() {
        const tipo = $(this).val();
        if (tipo === '1') { // Persona natural
            $('#lbl_DNI_RUC_modal').text('DNI *');
            $('#lbl_RAZ_APE_modal').text('Nombres Completos *');
        } else { // Persona jurídica u otro
            $('#lbl_DNI_RUC_modal').text('RUC *');
            $('#lbl_RAZ_APE_modal').text('Razón Social *');
        }
    });

    // Limpiar modal al cerrarse
    $('#entidadModal').on('hidden.bs.modal', function() {
        limpiarModal();
    });
}

function actualizarTitulo() {
    const tipoParam = new URLSearchParams(window.location.search).get('tipo') || 'clientes';
    $('#tipoEntidadTitulo').text(tipoParam.charAt(0).toUpperCase() + tipoParam.slice(1));
}

function abrirModalNuevo() {
    limpiarModal();
    $('#entidadModalLabel').text('Agregar Nueva Entidad');
    
    // Preseleccionar tipo según el filtro actual
    const tipoFiltro = new URLSearchParams(window.location.search).get('tipo');
    if (tipoFiltro === 'clientes') {
        $('#es_cliente_modal').prop('checked', true);
    } else if (tipoFiltro === 'proveedores') {
        $('#es_proveedor_modal').prop('checked', true);
    }
    
    $('#entidadModal').modal('show');
}

function abrirModalEditar(entidadId) {
    limpiarModal();
    $('#entidadModalLabel').text('Editar Entidad');
    
    $.ajax({
        url: window.entidadesConfig.routes.getdata + '/' + entidadId,
        type: 'GET',
        success: function(response) {
            if(response.success) {
                const data = response.data;
                $('#entidad_id_modal').val(data.id);
                $('#tipo_cliente_modal').val(data.tipo_cliente_id).trigger('change');
                $('#ruc_modal').val(data.ruc);
                $('#razon_social_modal').val(data.razon_social);
                $('#nombre_comercial_modal').val(data.nombre_comercial);
                $('#direccion_modal').val(data.direccion);
                $('#telefono_modal').val(data.telefono);
                $('#email_modal').val(data.email);
                $('#pagina_web_modal').val(data.pagina_web);
                $('#grupo_cliente_id_modal').val(data.grupo_cliente_id);
                $('#es_cliente_modal').prop('checked', data.es_cliente == 1 || data.es_cliente === true);
                $('#es_proveedor_modal').prop('checked', data.es_proveedor == 1 || data.es_proveedor === true);
                $('#entidadModal').modal('show');
            } else {
                mostrarError(response.message || 'No se pudieron cargar los datos de la entidad.');
            }
        },
        error: function() {
            mostrarError('Ocurrió un error al intentar obtener los datos de la entidad.');
        }
    });
}

function limpiarModal() {
    $('#entidadForm')[0].reset();
    $('#entidad_id_modal').val('');
    $('#clasificacionHelp').text('');
    $('#entidadForm .is-invalid').removeClass('is-invalid');
    $('#entidadForm .invalid-feedback').remove();
}

async function buscarDocumento() {
    const rucDni = $("#ruc_modal").val().trim();
    const tipoClienteId = $("#tipo_cliente_modal").val();

    if (!tipoClienteId) {
        mostrarAdvertencia("Seleccione el Tipo de Persona primero.");
        $("#tipo_cliente_modal").focus();
        return;
    }
    
    if (!rucDni) {
        mostrarAdvertencia("Ingrese un DNI o RUC válido.");
        $("#ruc_modal").focus();
        return;
    }

    // Validación de longitud
    if (tipoClienteId == '1' && rucDni.length !== 8) {
        mostrarAdvertencia("El DNI debe tener 8 dígitos.");
        $("#ruc_modal").focus();
        return;
    } else if (tipoClienteId == '2' && rucDni.length !== 11) {
        mostrarAdvertencia("El RUC debe tener 11 dígitos.");
        $("#ruc_modal").focus();
        return;
    }

    $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Buscando...');

    try {
        const response = await $.post(window.entidadesConfig.routes.getsunat, { ruc: rucDni });
        const datos = typeof response === 'string' ? JSON.parse(response) : response;

        if (datos.error || (datos.status !== 200 && !datos.data)) {
            mostrarError(datos.message || 'DNI o RUC no válido, no registrado, o error en la consulta.');
            $("#ruc_modal").focus();
            return;
        }

        const info = datos.data || datos;
        $("#razon_social_modal").val(info.razon_social || info.nombre_o_razon_social || info.nombre_completo || '');
        $("#direccion_modal").val(info.direccion || info.direccion_completa || '');

        if (info.id_entidad_local) {
            $('#entidad_id_modal').val(info.id_entidad_local);
            mostrarExito(`La entidad con RUC/DNI: ${info.ruc || info.numero} ya está registrada. Se han cargado sus datos.`);
        } else if (info.estado === 'nuevo' || (datos.status === 200 && datos.data)) {
            mostrarExito('Verifique los datos y complete los campos faltantes. Luego presione Guardar.');
        } else if (info.estado === 'existe') {
            $('#entidad_id_modal').val(info.id);
            mostrarExito(`La entidad con RUC/DNI: ${info.ruc} ya está registrada en su sistema. Se han cargado sus datos.`);
        }

        if (info.tipo_persona_api) {
            if (info.tipo_persona_api === 'NATURAL' && $('#tipo_cliente_modal').val() !== '1') {
                $('#tipo_cliente_modal').val('1').change();
            }
            if (info.tipo_persona_api === 'JURIDICA' && $('#tipo_cliente_modal').val() !== '2') {
                $('#tipo_cliente_modal').val('2').change();
            }
        } else if (info.tipo) {
            $('#tipo_cliente_modal').val(String(info.tipo)).change();
        }
    } catch (error) {
        console.error("Error en la consulta externa:", error);
        mostrarError("Ocurrió un error al consultar el servicio externo. Verifique la consola para más detalles.");
    } finally {
        $('#importar_modal').prop('disabled', false).html('<i class="fa fa-search"></i> Buscar');
    }
}

function guardarEntidad() {
    limpiarErrores();

    const esCliente = $('#es_cliente_modal').is(':checked') ? 1 : 0;
    const esProveedor = $('#es_proveedor_modal').is(':checked') ? 1 : 0;
    
    if (!esCliente && !esProveedor) {
        $('#es_cliente_modal').addClass('is-invalid');
        $('#es_proveedor_modal').addClass('is-invalid');
        $('#clasificacionHelp').text('Debe seleccionar si es Cliente, Proveedor o Ambos.').addClass('text-danger');
        mostrarError('Debe seleccionar si la entidad es Cliente, Proveedor o Ambos.');
        return;
    }

    const formData = $('#entidadForm').serializeArray();
    formData.push({name: 'es_cliente', value: esCliente});
    formData.push({name: 'es_proveedor', value: esProveedor});

    $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

    $.ajax({
        url:  window.entidadesConfig.routes.store,
        type: 'POST',
        data: formData,
        success: function(response) {
            $('#entidadModal').modal('hide');
            dtable.ajax.reload();
            mostrarExito(response.success || 'Entidad guardada correctamente.');
        },
        error: function(xhr) {
            if (xhr.status === 422) {
                manejarErroresValidacion(xhr.responseJSON.errors);
            } else {
                mostrarError(xhr.responseJSON.message || 'Ocurrió un error al guardar la entidad.');
            }
        },
        complete: function() {
            $('#guardarEntidadModal').prop('disabled', false).html('Guardar Cambios');
        }
    });
}

function eliminarEntidad(entidadId) {
    Swal.fire({
        title: '¿Está seguro?',
        text: "¡No podrá revertir esta acción!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sí, eliminar!',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                url: window.entidadesConfig.routes.destroy + '/' + entidadId,
                type: 'DELETE',
                success: function(response) {
                    dtable.ajax.reload();
                    mostrarExito(response.success || 'Entidad eliminada correctamente.');
                },
                error: function(xhr) {
                    mostrarError(xhr.responseJSON.message || 'Ocurrió un error al eliminar la entidad.');
                }
            });
        }
    });
}

function limpiarErrores() {
    $('#entidadForm .is-invalid').removeClass('is-invalid');
    $('#entidadForm .invalid-feedback').remove();
    $('#clasificacionHelp').text('').removeClass('text-danger');
}

function manejarErroresValidacion(errors) {
    let errorMsg = 'Por favor corrija los siguientes errores:<br>';
    
    $.each(errors, function(key, value) {
        errorMsg += `- ${value[0]}<br>`;
        const field = $(`#${key}_modal`).length ? $(`#${key}_modal`) : $(`[name="${key}"]`);
        field.addClass('is-invalid');
        field.closest('.form-group').append(`<div class="invalid-feedback">${value[0]}</div>`);
    });
    
    mostrarError("Error de validación. Revise los campos marcados.");
}

function mostrarError(mensaje) {
    toastr.error(mensaje);
}

function mostrarExito(mensaje) {
    toastr.success(mensaje);
}

function mostrarAdvertencia(mensaje) {
    toastr.warning(mensaje);
}