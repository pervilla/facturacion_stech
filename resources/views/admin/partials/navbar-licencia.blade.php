@if (isset($licencia_info))
    @php
        $dias_restantes = $licencia_info->dias_restantes;
        $esta_activa = $licencia_info->esta_activa;
        $color_btn = $esta_activa ? 'btn-success' : 'btn-danger';
        $texto_btn = $esta_activa ? $dias_restantes . ' días' : 'Vencida';
    @endphp

    <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#" aria-expanded="false">
            <span class="badge {{ $color_btn }} p-2">
                <i class="fas fa-key mr-1"></i> {{ $texto_btn }}
            </span>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right" style="min-width: 300px;">
            <span class="dropdown-item dropdown-header bg-light">
                <strong>Información de Licencia</strong>
            </span>
            <div class="dropdown-divider"></div>

            <div class="p-3">
                @if (!$esta_activa)
                    <div class="alert alert-danger py-2 px-3 mb-2 text-center">
                        <i class="fas fa-exclamation-triangle mr-1"></i> <strong>Licencia Vencida</strong>
                    </div>
                @endif

                <table class="table table-sm mb-0">
                    <tr>
                        <td class="text-muted"><i class="fas fa-calendar-check mr-2"></i> Inicio:</td>
                        <th class="text-right">{{ $licencia_info->fecha_inicio->format('d/m/Y') }}</th>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="fas fa-calendar-times mr-2"></i> Fin:</td>
                        <th class="text-right text-{{ $esta_activa ? 'dark' : 'danger' }}"
                            id="licencia-fecha-fin-display">
                            {{ $licencia_info->fecha_fin->format('d/m/Y') }}
                        </th>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="fas fa-clock mr-2"></i> Transcurrido:</td>
                        <th class="text-right">{{ $licencia_info->dias_transcurridos }} días</th>
                    </tr>
                    <tr>
                        <td class="text-muted"><i class="fas fa-hourglass-half mr-2"></i> Restante:</td>
                        <th class="text-right text-{{ $esta_activa ? 'success' : 'danger' }}"
                            id="licencia-dias-restantes-display">
                            {{ $esta_activa ? $dias_restantes : 0 }} días
                        </th>
                    </tr>
                </table>

                <div class="mt-3">
                    <div class="progress progress-xs">
                        <div class="progress-bar bg-{{ $esta_activa ? 'success' : 'danger' }}" role="progressbar"
                            style="width: {{ $licencia_info->porcentaje_transcurrido }}%"
                            aria-valuenow="{{ $licencia_info->porcentaje_transcurrido }}" aria-valuemin="0"
                            aria-valuemax="100">
                        </div>
                    </div>
                </div>

                @if (isset($es_soporte) && $es_soporte)
                    <div class="dropdown-divider my-3"></div>
                    <div id="soporte-panel">
                        <h6 class="text-center text-primary mb-2"><i class="fas fa-tools mr-1"></i> Panel de Soporte
                        </h6>
                        <div class="form-group mb-2">
                            <label class="text-xs mb-1">Extender hasta:</label>
                            <input type="date" id="nueva_fecha_fin" class="form-control form-control-sm"
                                value="{{ $licencia_info->fecha_fin->format('Y-m-d') }}">
                        </div>
                        <button type="button" onclick="actualizarLicencia({{ $licencia_info->id }})"
                            class="btn btn-primary btn-block btn-sm">
                            Actualizar Fecha
                        </button>
                    </div>

                    <script>
                        function actualizarLicencia(id) {
                            const fecha = document.getElementById('nueva_fecha_fin').value;
                            if (!fecha) return;

                            Swal.fire({
                                title: '¿Actualizar licencia?',
                                text: "Se cambiará la fecha de vencimiento",
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonColor: '#3085d6',
                                cancelButtonColor: '#d33',
                                confirmButtonText: 'Sí, actualizar'
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    fetch(`{{ url('admin/licencia') }}/${id}/update`, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                            },
                                            body: JSON.stringify({
                                                fecha_fin: fecha
                                            })
                                        })
                                        .then(response => response.json())
                                        .then(data => {
                                            if (data.success) {
                                                Swal.fire('¡Éxito!', data.message, 'success').then(() => {
                                                    location.reload();
                                                });
                                            } else {
                                                Swal.fire('Error', data.message, 'error');
                                            }
                                        });
                                }
                            });
                        }
                    </script>
                @endif
            </div>
        </div>
    </li>
@endif
