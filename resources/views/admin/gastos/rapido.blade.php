@extends('adminlte::page')

@section('title', 'Registro Rápido de Gastos')

@section('content_header')
    <h1>Registro Rápido de Gastos</h1>
@stop
@section('plugins.Select2', true)
@section('plugins.Toastr', true)
@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card card-outline card-danger">
                <div class="card-header">
                    <h3 class="card-title">Ingresar Gasto Operativo</h3>
                </div>
                <div class="card-body">
                    <p class="text-muted">Use este formulario para registrar pagos de luz, agua, alquileres o sueldos que no
                        requieren ingreso de mercadería al almacén.</p>

                    <form action="{{ route('admin.gastos.store') }}" method="POST">
                        @csrf

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Unidad de Negocio / Empresa</label>
                                <select name="empresa_id" class="form-control select2" required>
                                    <option value="">Seleccione Empresa...</option>
                                    @foreach ($empresas as $emp)
                                        <option value="{{ $emp->id }}"
                                            {{ old('empresa_id') == $emp->id ? 'selected' : '' }}>
                                            {{ $emp->empresa }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Fecha</label>
                                <input type="date" name="fecha" class="form-control" value="{{ date('Y-m-d') }}"
                                    required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label>Tipo de Gasto (Para Contabilidad)</label>
                                <select name="tipo_gasto" id="tipo_gasto" class="form-control" required>
                                    <option value="">Seleccione tipo...</option>
                                    <option value="servicios" {{ old('tipo_gasto') == 'servicios' ? 'selected' : '' }}>
                                        Servicios (Luz, Agua, Alquiler, Otros)</option>
                                    <option value="personal" {{ old('tipo_gasto') == 'personal' ? 'selected' : '' }}>
                                        Personal (Sueldos, Planilla)</option>
                                    <option value="otros" {{ old('tipo_gasto') == 'otros' ? 'selected' : '' }}>Otros Gastos
                                    </option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>Categoría Financiera</label>
                                <select name="categoria_id" id="categoria_id" class="form-control" required disabled>
                                    <option value="">Seleccione categoría...</option>
                                    @foreach ($categorias as $cat)
                                        <option value="{{ $cat->id }}" data-ref="{{ $cat->tipo_gasto_ref }}"
                                            {{ old('categoria_id') == $cat->id ? 'selected' : '' }}>
                                            {{ $cat->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Monto (S/)</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text"><i class="fas fa-money-bill-wave"></i></span>
                                </div>
                                <input type="number" name="monto" step="0.01"
                                    class="form-control form-control-lg text-primary" placeholder="0.00" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Concepto / Glosa</label>
                            <input type="text" name="concepto" class="form-control"
                                placeholder="Ej: Pago de alquiler Enero o Sueldo de Juan Perez" required>
                        </div>

                        <div class="card-footer bg-transparent p-0 mt-4">
                            <button type="submit" class="btn btn-danger btn-lg btn-block">
                                <i class="fas fa-save"></i> REGISTRAR GASTO
                            </button>
                            <a href="{{ route('admin.reportes.consolidado') }}"
                                class="btn btn-default btn-block">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script>
        $(document).ready(function() {
            $('.select2').select2({
                theme: 'bootstrap4'
            });

            const tipoGasto = $('#tipo_gasto');
            const categoriaId = $('#categoria_id');
            const allOptions = categoriaId.find('option').clone();

            tipoGasto.on('change', function() {
                const selectedType = $(this).val();

                // Limpiar y resetear
                categoriaId.empty().append('<option value="">Seleccione categoría...</option>');

                if (selectedType) {
                    categoriaId.prop('disabled', false);

                    // Filtrar opciones
                    allOptions.each(function() {
                        const optionRef = $(this).data('ref');
                        if (optionRef === selectedType || optionRef === 'otros') {
                            categoriaId.append($(this).clone());
                        }
                    });
                } else {
                    categoriaId.prop('disabled', true);
                }
            });

            // Trigger on load if old value exists
            if (tipoGasto.val()) {
                tipoGasto.trigger('change');
            }
        });
    </script>
@stop
