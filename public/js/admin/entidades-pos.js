$(document).ready(function() {    
    // Inicializar modal para POS
    function initEntidadModalPOS() {
        // Detectar configuración disponible
        const config = window.entidadesPosConfig || window.entidadesHospitalityConfig || window.entidadesFacturarConfig;
        
        // Configuración AJAX básica
        const csrfToken = config?.csrfToken || $('meta[name="csrf-token"]').attr('content');
        if (csrfToken) {
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': csrfToken
                }
            });
        }

        // Abrir modal desde el botón en POS
        $('[data-target="#modalClientePOS"], [data-target="#modalClienteHospitality"], [data-target="#modalClienteFacturar"]').on('click', function() {
            const target = $(this).data('target');
            $(target).modal('show');
        });

        // Buscar en SUNAT/RENIEC
        $('#importarPOS, #importarHospitality, #importarFacturar').on('click', function() {
            buscarDocumentoPOS();
        });

        // Guardar entidad
        $('#guardarEntidadPOS, #guardarEntidadHospitality, #guardarEntidadFacturar').on('click', function() {
            guardarEntidadPOS();
        });

        // Cambiar etiquetas según tipo de persona
        $('#tipo_cliente_modal').on('change', function() {
            const tipo = $(this).val();
            $('#lbl_DNI_RUC_modal').text(tipo === '1' ? 'DNI *' : 'RUC *');
            $('#lbl_RAZ_APE_modal').text(tipo === '1' ? 'Nombres Completos *' : 'Razón Social *');
        });
    }

    // Función para buscar documento en POS
    async function buscarDocumentoPOS() {
        const config = window.entidadesPosConfig || window.entidadesHospitalityConfig || window.entidadesFacturarConfig;
        const rucDni = $("#ruc_modal").val().trim();
        const tipoClienteId = $("#tipo_cliente_modal").val();

        // Usar ruta por defecto si no hay configuración
        const sunatUrl = config?.routes?.getsunat || '/admin/entidades/getsunat';

        if (!tipoClienteId) {
            alert("Seleccione el Tipo de Persona primero.");
            return;
        }
        
        if (!rucDni) {
            alert("Ingrese un DNI o RUC válido.");
            return;
        }

        $('#importarPOS, #importarHospitality, #importarFacturar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Buscando...');

        try {
            const response = await $.post(sunatUrl, { ruc: rucDni });
            const datos = typeof response === 'string' ? JSON.parse(response) : response;

            if (datos.error || (datos.status !== 200 && !datos.data)) {
                alert(datos.message || 'DNI o RUC no válido');
                return;
            }

            const info = datos.data || datos;
            $("#razon_social_modal").val(info.razon_social || info.nombre_o_razon_social || info.nombre_completo || '');
            $("#direccion_modal").val(info.direccion || info.direccion_completa || '');

            if (info.id_entidad_local) {
                $('#entidad_id_modal').val(info.id_entidad_local);
                alert(`Cliente ya registrado: ${info.ruc || info.numero}`);
            }
        } catch (error) {
            console.error("Error:", error);
            alert("Error al consultar");
        } finally {
            $('#importarPOS, #importarHospitality, #importarFacturar').prop('disabled', false).html('<i class="fa fa-search"></i> Buscar');
        }
    }

    // Función para guardar entidad en POS
    function guardarEntidadPOS() {
        const config = window.entidadesPosConfig || window.entidadesHospitalityConfig || window.entidadesFacturarConfig;
        
        // Usar ruta por defecto si no hay configuración
        const storeUrl = config?.routes?.store || '/admin/entidades/store';
        
        const activeForm = $('#entidadFormPOS:visible, #entidadFormHospitality:visible, #entidadFormFacturar:visible').first();
        const formData = activeForm.serializeArray();
        formData.push({name: 'es_cliente', value: 1}); // Siempre es cliente en POS

        $('#guardarEntidadPOS, #guardarEntidadHospitality, #guardarEntidadFacturar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Guardando...');

        $.ajax({
            url: storeUrl,
            type: 'POST',
            data: formData,
            success: function(response) {
                $('#modalClientePOS, #modalClienteHospitality, #modalClienteFacturar').modal('hide');
                alert('Cliente guardado correctamente');
                
                // Actualizar Select2 con el nuevo cliente
                const selects = ['#cliente', '#cliente_orden', '#cliente_facturar'];
                selects.forEach(selector => {
                    const $select = $(selector);
                    if ($select.length && $select.data('select2')) {
                        const newOption = new Option(response.text, response.id, true, true);
                        $select.append(newOption).trigger('change');
                    }
                });
                
                // Actualizar campos relacionados
                $('#ruc').val(response.data.ruc || '');
                $('#domicilio1').val(response.data.direccion || '');
                $('#telefono_movil_1').val(response.data.telefono || '');
            },
            error: function(xhr) {
                if (xhr.status === 422) {
                    mostrarErroresValidacionPOS(xhr.responseJSON.errors);
                } else {
                    alert(xhr.responseJSON?.message || 'Error al guardar');
                }
            },
            complete: function() {
                $('#guardarEntidadPOS, #guardarEntidadHospitality, #guardarEntidadFacturar').prop('disabled', false).html('Guardar Cambios');
            }
        });
    }

    // Mostrar errores de validación en POS
    function mostrarErroresValidacionPOS(errors) {
        $('#entidadFormPOS .is-invalid, #entidadFormHospitality .is-invalid, #entidadFormFacturar .is-invalid').removeClass('is-invalid');
        $('#entidadFormPOS .invalid-feedback, #entidadFormHospitality .invalid-feedback, #entidadFormFacturar .invalid-feedback').remove();

        let errorMsg = 'Corrija los siguientes errores:<ul>';
        
        for (const [field, messages] of Object.entries(errors)) {
            errorMsg += `<li>${messages[0]}</li>`;
            const input = $(`#${field}_modal`);
            input.addClass('is-invalid');
            input.after(`<div class="invalid-feedback">${messages[0]}</div>`);
        }
        
        errorMsg += '</ul>';
        alert('Corrija los errores en el formulario');
    }

    // Inicializar
    initEntidadModalPOS();
});