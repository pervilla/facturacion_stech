@extends('adminlte::page')
@section('title', 'Empresa')

@section('content_header')
    <style>
        .card-header .fa {
            transition: .3s transform ease-in-out;
        }

        .card-header .collapsed .fa {
            transform: rotate(90deg);
        }

        /* ═══════════════════════════════════════════
               POS PRODUCT GRID — MODERN RESPONSIVE DESIGN
               ═══════════════════════════════════════════ */

        /* ---------- Grid container ---------- */
        /* Filterizr usa posición absoluta, por lo tanto usamos Bootstrap cols      */
        /* Las columnas se definen en el HTML con col-xl-2 col-md-3 col-sm-4 col-6  */
        .filter-container {
            padding: 6px 6px 6px 10px;
        }

        /* Asegurar que cada celda no tenga padding extra que rompa el cálculo */
        .filtr-item {
            padding: 3px 0 0 10px !important;
        }

        /* ---------- Tarjeta de producto ---------- */
        .card-product {
            height: 130px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #fff;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .07);
            transition: box-shadow .15s ease, transform .15s ease;
        }

        .card-product:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
            transform: translateY(-1px);
        }

        /* ---------- Título del producto ---------- */
        .producto-title {
            flex: 0 0 auto;
            height: 44px;
            font-size: 0.72rem;
            font-weight: 700;
            line-height: 1.25;
            padding: 6px 8px 4px;
            background: #f8fafc;
            border: none;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            white-space: normal;
            color: #1e293b;
            cursor: pointer;
            width: 100%;
            transition: background .12s ease;
        }

        .producto-title:hover {
            background: #eff6ff;
        }

        /* ---------- Contenedor de botones de unidad ---------- */
        .unidades-container {
            flex: 1 1 auto;
            display: flex;
            flex-direction: column;
        }

        /* ---------- Botón de unidad ---------- */
        .unidad-btn {
            flex: 1 1 auto;
            min-height: 0;
            padding: 0 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
            border: none;
            border-top: 1px solid #e2e8f0;
            cursor: pointer;
            transition: background .12s ease;
        }

        .unidad-btn:first-child {
            border-top: none;
        }

        .unidad-btn:hover {
            background: #eff6ff;
        }

        .unidad-label {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 0.65rem;
            font-weight: 600;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: .3px;
        }

        .unidad-label i {
            font-size: 0.6rem;
            color: #94a3b8;
        }

        .unidad-price {
            font-size: 0.68rem;
            font-weight: 700;
            color: #2563eb;
            background: #eff6ff;
            border-radius: 10px;
            padding: 1px 6px;
            white-space: nowrap;
        }

        /* ---------- Chips de Categoría ---------- */
        .category-filter-container {
            overflow-x: auto;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
            padding: 8px 10px 6px;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }

        .category-filter-container::-webkit-scrollbar {
            display: none;
        }

        .category-chip {
            display: inline-block;
            padding: 4px 14px;
            margin-right: 6px;
            border-radius: 20px;
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            font-size: 0.78rem;
            font-weight: 600;
            transition: all .18s ease;
            user-select: none;
        }

        .category-chip:hover {
            background: #e2e8f0;
            transform: translateY(-1px);
        }

        .category-chip.active {
            background: #2563eb;
            color: #fff;
            border-color: #2563eb;
            box-shadow: 0 2px 8px rgba(37, 99, 235, .28);
        }

        /* ---------- Responsive Tabletas (<=992px) --→ 3 columnas ---------- */
        @media (max-width: 992px) {
            .card-product {
                height: 120px;
            }
        }

        /* ---------- Responsive Celulares (<=576px) --→ 3 columnas ---------- */
        @media (max-width: 576px) {
            .filter-container {
                padding: 4px 4px 4px 10px;
            }

            .card-product {
                height: 115px;
            }

            .producto-title {
                height: 40px;
                font-size: 0.65rem;
                padding: 5px 6px 3px;
            }

            .unidad-label {
                font-size: 0.58rem;
            }

            .unidad-price {
                font-size: 0.6rem;
                padding: 1px 5px;
            }
        }

        /* ═══════════════════════════════════════════
               POS CATÁLOGO 3 NIVELES — MÓVIL FIRST
               ═══════════════════════════════════════════ */
        .pos-models-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 10px;
            padding: 4px 2px 10px;
        }

        .pos-model-card {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: space-between;
            min-height: 108px;
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
            text-align: left;
            cursor: pointer;
            transition: box-shadow .15s ease, transform .12s ease, border-color .12s ease;
            width: 100%;
        }

        .pos-model-card:hover,
        .pos-model-card:active {
            border-color: #bfdbfe;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .14);
            transform: translateY(-1px);
        }

        .pos-model-name {
            font-size: 0.84rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.25;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .pos-model-meta {
            font-size: 0.68rem;
            color: #64748b;
            margin-top: 4px;
        }

        .pos-model-price {
            margin-top: 8px;
            font-size: 0.82rem;
            font-weight: 800;
            color: #2563eb;
            background: #eff6ff;
            border-radius: 8px;
            padding: 2px 8px;
        }

        .pos-model-price:empty {
            display: none;
        }

        .pos-sheet-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, .45);
            z-index: 1050;
            opacity: 0;
            visibility: hidden;
            transition: opacity .2s ease, visibility .2s ease;
        }

        .pos-sheet-backdrop.show {
            opacity: 1;
            visibility: visible;
        }

        .pos-sheet {
            position: fixed;
            left: 50%;
            bottom: 0;
            width: min(560px, 100%);
            max-height: 75vh;
            display: flex;
            flex-direction: column;
            background: #fff;
            border-radius: 18px 18px 0 0;
            box-shadow: 0 -8px 30px rgba(15, 23, 42, .22);
            z-index: 1051;
            transform: translate(-50%, 105%);
            transition: transform .24s cubic-bezier(.22, 1, .36, 1);
            padding-bottom: env(safe-area-inset-bottom, 0px);
        }

        .pos-sheet.show {
            transform: translate(-50%, 0);
        }

        .pos-sheet-handle {
            width: 42px;
            height: 4px;
            border-radius: 999px;
            background: #cbd5e1;
            margin: 8px auto 2px;
            flex: 0 0 auto;
        }

        .pos-sheet-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 8px 16px 10px;
            border-bottom: 1px solid #e2e8f0;
            flex: 0 0 auto;
        }

        .pos-sheet-title {
            font-size: 1rem;
            font-weight: 800;
            color: #0f172a;
        }

        .pos-sheet-subtitle {
            font-size: 0.75rem;
            color: #64748b;
        }

        .pos-sheet-close {
            border: none;
            background: #f1f5f9;
            color: #475569;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex: 0 0 auto;
        }

        .pos-sheet-body {
            overflow-y: auto;
            padding: 10px 12px 14px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            -webkit-overflow-scrolling: touch;
        }

        .pos-variant-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            min-height: 52px;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            cursor: pointer;
            text-align: left;
            transition: background .12s ease, border-color .12s ease;
        }

        .pos-variant-btn:hover,
        .pos-variant-btn:active {
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .pos-variant-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .pos-variant-name {
            font-size: 0.88rem;
            font-weight: 700;
            color: #1e293b;
        }

        .pos-variant-sub {
            font-size: 0.72rem;
            color: #64748b;
        }

        .pos-variant-price {
            font-size: 0.9rem;
            font-weight: 800;
            color: #2563eb;
            white-space: nowrap;
        }

        body.pos-sheet-open {
            overflow: hidden;
        }

        @media (max-width: 576px) {
            .pos-models-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
            }

            .pos-model-card {
                min-height: 102px;
                padding: 10px;
            }

            .pos-model-name {
                font-size: 0.78rem;
            }
        }
    </style>
@stop

@section('content')
    <div class="content">
        <div class="content-fluid">
            <div style="height: 5px;"></div>
            <div class="row">
                <div class="col-md-8">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">Items</h3>
                            <div class="card-tools">
                                <!-- En la sección del input group donde está el botón -->
                                <div class="input-group input-group-sm" style="width: 200px;">
                                    <div class="input-group-prepend">
                                        <button class="btn btn-default">
                                            <b>S/.</b>
                                        </button>
                                    </div>
                                    <input type="text" id="table_total" name="table_total"
                                        class="form-control float-right" placeholder="Total">
                                    <div class="input-group-append">
                                        <button class="btn btn-default" id="btn-agregar-producto">
                                            <i class="fa fa-cart-plus"></i> Agregar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive mailbox-messages">
                                <table id="tabla_items" class="table table-hover table-striped">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Producto/Servicio</th>
                                            <th>Cantidad</th>
                                            <th>Unidad</th>
                                            <th>P.UND</th>
                                            <th>IGV</th>
                                            <th>P.TOT</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <div class="card card-primary card-outline">
                                <div id="headingOne" class="card-header">
                                    <h3 class="card-title">Productos</h3>
                                    <div class="card-tools">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="search" class="form-control float-right"
                                                placeholder="Buscar sabor o producto..." data-search>
                                            <div class="input-group-append">
                                                <button type="submit" class="btn btn-default">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                                <button type="button" class="btn btn-warning" id="toggle-filter-btn"
                                                    title="Filtrar por categoría">
                                                    <i class="fas fa-filter"></i>
                                                </button>
                                                <button type="button" class="d-block d-sm-none btn btn-primary"
                                                    data-toggle="collapse" data-target="#collapseOne" aria-expanded="true"
                                                    aria-controls="collapseOne">
                                                    <i class="fa fa-chevron-down pull-right"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Nivel 1: Filtro de Categorías / Familias -->
                                <div class="card-body pt-0 pb-0" id="category-filter-wrapper">
                                    <div class="category-filter-container">
                                        <div class="category-chip active" data-filter="all">Todos</div>
                                        @foreach ($categorias as $categoria)
                                            <div class="category-chip" data-filter="{{ $categoria->cat_id }}">
                                                {{ $categoria->cat_nombre }}
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Nivel 2: Modelos y Nivel 3: Presentaciones (bottom sheet) -->
                                <div class="card-body pt-2">
                                    <div id="pos-empty-state" class="text-center text-muted py-5" style="display: none;">
                                        <i class="fas fa-search fa-2x mb-2"></i>
                                        <p class="mb-0">No hay productos para mostrar</p>
                                    </div>
                                    <div id="pos-models-grid" class="pos-models-grid"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-primary card-outline">
                        {{-- Cabecera del almacén --}}
                        <div class="card-header bg-{{ $almacen_actual->alm_color ?? 'primary' }}">
                            <h3 class="card-title text-white">
                                <i class="fas fa-warehouse"></i>
                                {{ $almacen_actual->alm_nombre ?? 'Sin almacén' }}
                                <span class="badge badge-light ml-2">{{ $almacen_actual->alm_direccion ?? '' }}</span>
                            </h3>
                            <div class="card-tools">
                                <span class="badge badge-light">
                                    <i class="fas fa-box"></i> Almacén #{{ Session::get('almacen') }}
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            <input id="comprobante_id" name="comprobante_id" type="hidden" value="{{ $comprobante_id }}">
                            <div class="form-group">
                                <div class="row">
                                    <div class="col-6">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-id-card"></i></span>
                                            </div>
                                            <select class="form-control" name="tipo_documento" id="tipo_documento" required>
                                                <option data-tclie="">Seleccionar</option>
                                                @foreach ($tipo_documentos as $value_tipo_documentos)
                                                    <option value="{{ $value_tipo_documentos['id'] }}"
                                                        data-serie="{{ $value_tipo_documentos['serie'] }}"
                                                        data-tclie="{{ $value_tipo_documentos['id'] == 1 ? 2 : ($value_tipo_documentos['id'] == 3 ? 1 : '') }}">
                                                        {{ $value_tipo_documentos['tipo_documento'] }}
                                                        <span class="badge badge-{{ $almacen_actual->alm_color ?? 'secondary' }} ml-1">
                                                            {{ $value_tipo_documentos['serie'] }}
                                                        </span>
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <div class="input-group date" id="fecha_emision" data-target-input="nearest">
                                                <input type="text" class="form-control datetimepicker-input"
                                                    data-target="#fecha_emision">
                                                <div class="input-group-append" data-target="#fecha_emision"
                                                    data-toggle="datetimepicker">
                                                    <div class="input-group-text"><i class="fa fa-calendar"></i></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="row">
                                    <div class="col-12">
                                        <label class="small text-muted mb-1">Condición de venta</label>
                                        <select class="form-control form-control-sm" id="condicion_venta" name="condicion_venta">
                                            <option value="CONTADO">Contado</option>
                                            <option value="CREDITO">Crédito</option>
                                        </select>
                                    </div>
                                    <div class="col-6 mt-2 credito-pos-campo" style="display:none;">
                                        <label class="small text-muted mb-1">Días de crédito</label>
                                        <input type="number" class="form-control form-control-sm" id="dias_credito" name="dias_credito" min="0" max="365" value="30">
                                    </div>
                                    <div class="col-6 mt-2 credito-pos-campo" style="display:none;">
                                        <label class="small text-muted mb-1">Vencimiento</label>
                                        <input type="date" class="form-control form-control-sm" id="fecha_vencimiento" name="fecha_vencimiento">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="row">
                                    <div class="col-10">
                                        <div class="input-group">
                                            <div class="input-group-prepend">
                                                <span class="input-group-text"><i class="fa fa-id-badge"></i></span>
                                            </div>
                                            <input type="text" class="form-control bg-light font-weight-bold" id="serie" name="serie"
                                                placeholder="Serie" readonly style="max-width: 90px;" />
                                            <input type="numeric" class="form-control font-weight-bold" id="numero" name="numero"
                                                placeholder="Número" style="font-size: 1.1rem;" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="btn-group w-100 mb-3" role="group" aria-label="Cliente">
                                <div class="input-group-prepend">
                                    <div class="input-group-text">
                                        <i class="fa fa-user"></i>
                                    </div>
                                </div>
                                <select id="cliente" name="cliente" class="form-control select2-hidden-accessible"
                                    data-placeholder="Razón Social / Nombres" tabindex="-1" aria-hidden="true">
                                </select>
                                <div class="input-group-append">
                                    <button type="button" class="btn btn-default bg-gradient-info" data-toggle="modal"
                                        data-target="#modalClientePOS">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-share-square"></i></span>
                                    </div>
                                    <input type="text" id='ruc' name='ruc' class="form-control"
                                        placeholder="RUC/DNI">
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-home"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="domicilio1" name="domicilio1"
                                        placeholder="DIRECCIÓN" />
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-phone"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="telefono_movil_1"
                                        name="telefono_movil_1" placeholder="TELEFONO" />
                                    <input type="hidden" id="estado" name="estado" />
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text"><i class="fa fa-car"></i></span>
                                    </div>
                                    <input type="text" class="form-control" id="observaciones" name="observaciones"
                                        placeholder="Observaciones" />
                                    <input type="hidden" id="estado" name="estado" />
                                </div>
                            </div>
                        </div>
                        <div class="card-footer">
                            <div class="btn-group" role="group" aria-label="Facturacion">
                                <button type="button" class="btn btn-primary" id="cpguarda_print"><i
                                        class="fa fa-print"></i> Guardar e Imprimir</button>
                                <button type="button" class="btn btn-secondary" id="cpguarda_pdf"><i
                                        class="fa fa-file-pdf"></i> Guardar y Descargar</button>
                                <button type="button" class="btn btn-success" id="cpcancela">Cancelar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <style>
        /* Asegurar altura consistente */
        .btn-group {
            height: 38px;
            /* Altura estándar de Bootstrap */
        }

        .btn-group>.select2-container .select2-selection {
            height: 38px !important;
            line-height: 26px;
            padding: 0.375rem 0.75rem;
        }

        .btn-group>.select2-container .select2-selection .select2-selection__rendered {
            line-height: 26px;
        }

        .btn-group>.select2-container .select2-selection .select2-selection__arrow {
            height: 38px;
            right: 10px;
        }

        .btn-group>.input-group-prepend .input-group-text,
        .btn-group>.input-group-append .btn {
            height: 38px;
            display: flex;
            align-items: center;
            padding: 0.375rem 0.75rem;
        }

        /* Alineación vertical de iconos */
        .btn-group>.input-group-prepend .input-group-text i,
        .btn-group>.input-group-append .btn i {
            line-height: 1;
        }
    </style>
    @include('admin.modals.entidad_comercial_m', [
        'modalId' => 'modalClientePOS',
        'formId' => 'entidadFormPOS',
        'submitButtonId' => 'guardarEntidadPOS',
        'searchButtonId' => 'importarPOS',
        'title' => 'Nuevo Cliente',
        'focusEsCliente' => true,
        'showEsProveedor' => false,
    ])
    @include('admin.modals.producto')

    <!-- Modal de Autorización para Precios -->
    <div class="modal fade" id="modalAutorizacion" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning">
                    <h4 class="modal-title"><i class="fas fa-lock"></i> Autorización Requerida</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <form id="formAutorizacion">
                    <div class="modal-body">
                        <p class="text-center mb-3">Se requiere autorización para modificar precios</p>
                        <div class="form-group">
                            <label>Usuario Autorizado:</label>
                            <select class="form-control" id="usuarioAutorizado" required>
                                <option value="">Seleccionar usuario...</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Contraseña:</label>
                            <input type="password" class="form-control" id="passwordAutorizacion" required>
                        </div>
                        <div class="form-group">
                            <label>Nuevo Valor:</label>
                            <input type="number" step="0.01" class="form-control" id="nuevoValor" required>
                        </div>
                        <input type="hidden" id="campoAutorizar">
                        <input type="hidden" id="productoIdAutorizar">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Autorizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bottom sheet de presentaciones (Nivel 3) -->
    <div id="pos-sheet-backdrop" class="pos-sheet-backdrop"></div>
    <div id="pos-variant-sheet" class="pos-sheet" role="dialog" aria-modal="true" aria-labelledby="pos-sheet-title">
        <div class="pos-sheet-handle"></div>
        <div class="pos-sheet-header">
            <div>
                <div id="pos-sheet-title" class="pos-sheet-title"></div>
                <div id="pos-sheet-subtitle" class="pos-sheet-subtitle"></div>
            </div>
            <button type="button" class="pos-sheet-close" id="pos-sheet-close" aria-label="Cerrar">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="pos-sheet-body" class="pos-sheet-body"></div>
    </div>
@stop


@section('plugins.Bootstrapdatepicker', true)
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugin', true)
@section('plugins.Select2', true)
@section('plugins.Stepper', true)
@section('plugins.SweetSwal.fire2', true)
@section('plugins.Sweetalert2', true)
@section('plugins.Toastr', true)
@section('js')
    <script>
        // Configuración para POS
        const entidadesPosConfig = {
            routes: {
                getdata: "{{ route('admin.entidades.getdata', '') }}",
                store: "{{ route('admin.entidades.store') }}",
                getsunat: "{{ route('admin.entidades.getsunat') }}",
                select2: "{{ route('admin.entidades.select2') }}"
            },
            csrfToken: "{{ csrf_token() }}"
        };
    </script>
    <script src="{{ asset('js/admin/entidades-pos.js') }}"></script>
    <script type="text/javascript">
        $(function() {
            // Basic setup
            const CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN
                }
            });

            // Helper functions
            const showAlert = (title, text, icon, timer = 1500) => {
                Swal.fire({
                    title,
                    text,
                    icon,
                    showConfirmButton: false,
                    timer
                });
            };

            // Calculate values for items
            const calculateItemValues = (quantity, unitPrice, factorConversion, costo) => {
                // Ensure values are valid numbers
                quantity = parseFloat(quantity);
                unitPrice = parseFloat(unitPrice);
                factorConversion = parseFloat(factorConversion);

                // Return defaults if any values are NaN
                if (isNaN(quantity) || isNaN(unitPrice) || isNaN(factorConversion)) {
                    return {
                        cantidad: 0,
                        importe: 0,
                        total: 0,
                        igv: 0,
                        costo: 0,
                        subtotal: 0,
                        precio_base: 0,
                        descuento: 0,
                        factor_conversion: factorConversion
                    };
                }

                // Calculate values
                const igvRate = {{ session('igv') }};
                const total = Math.round(quantity * unitPrice * factorConversion * 100) / 100;
                const igv = Math.round((total - (total / (1 + igvRate))) * 100) / 100;
                const subtotal = Math.round((total - igv) * 100) / 100;
                const precio_base = Math.round((unitPrice / (1 + igvRate)) * 100) / 100;

                return {
                    cantidad: quantity,
                    importe: unitPrice,
                    total,
                    igv,
                    costo,
                    subtotal,
                    precio_base,
                    descuento: 0,
                    factor_conversion: factorConversion
                };
            };

            // Update item in database (Optimistic UI update)
            const updateItem = (data, updatedData) => {
                // Actualizar interfaz local inmediatamente
                Object.assign(data, updatedData);
                const rowNode = dtableReque.row(`#${data.producto_id}`);
                if (rowNode.length) {
                    rowNode.data(data).draw(false);
                }

                // Enviar petición en background
                $.post("{{ url('admin/items/store') }}", {
                    producto_id: data.producto_id,
                    descripcion: data.descripcion,
                    comprobante_id: {{ $comprobante_id }},
                    categoria_id: data.categoria_id,
                    unidad_id: data.unidad_id,
                    tipo_igv_id: {{ session('tipo_igv_id') }},
                    ...updatedData
                }).fail(function() {
                    showAlert('Error', 'No se pudo guardar la modificación en el servidor', 'error');
                });
            };


            // Initialize DataTable
            const dtableReque = $('#tabla_items').DataTable({
                rowId: "producto_id",
                ajax: {
                    url: "{{ url('admin/vender/listprod') }}",
                    type: "POST",
                    data: {
                        comprobante_id: () => $("#comprobante_id").val()
                    }
                },
                columns: [{
                        data: 'producto_id'
                    },
                    {
                        data: 'descripcion'
                    },
                    {
                        data: 'cantidad',
                        render: (data, type, row) =>
                            `<input type='text' id='CAN_${row.producto_id}' data-id='${row.producto_id}' data-local='${row.comprobante_id}' class='form-control form-control-sm rowCant' style='width:60px;' value='${row.cantidad}'>`
                    },
                    {
                        data: 'medida_select'
                    },
                    {
                        data: 'importe',
                        render: (data, type, row) =>
                            `<input type='text' id='IMP_${row.producto_id}' data-id='${row.producto_id}' data-local='${row.comprobante_id}' class='form-control form-control-sm rowImporte' style='width:60px;' value='${row.importe}'>`
                    },
                    {
                        data: 'igv',
                        render: (data) => (parseFloat(data) || 0).toFixed(2)
                    },
                    {
                        data: 'total',
                        render: (data, type, row) =>
                            `<input type='text' id='TOT_${row.producto_id}' data-id='${row.producto_id}' data-local='${row.comprobante_id}' class='form-control form-control-sm rowTotal' style='width:60px;' value='${row.total}'>`
                    },
                    {
                        data: 'total',
                        render: () =>
                            '<a class="item_mas" href="#"><i class="fa fa-plus-circle text-success"></i></a>&nbsp;&nbsp;<a class="item_menos" href="#"><i class="fa fa-minus-circle"></i></a>&nbsp;&nbsp;<a class="item_elim" href="#"><i class="fa fa-trash text-danger"></i></a>'
                    },
                ],
                columnDefs: [{
                    targets: [3],
                    className: 'text-left'
                }],
                searching: false,
                paging: false,
                responsive: true,
                autoWidth: false,
                ordering: false,
                language: {
                    processing: "Actualizando. Espere por favor..."
                },
                footerCallback: function(row, data, start, end, display) {
                    const total = this.api().column(6).data().reduce((a, b) => parseFloat(a) +
                        parseFloat(b), 0);
                    $("#table_total").val(total || 0);
                }
            });

            // Product modal functions
            function openProductModal() {
                $('#modal-producto').modal('show').on('shown.bs.modal', function() {
                    const searchInput = $("#busqueda");
                    searchInput.val('').focus();
                    setTimeout(() => searchInput.focus(), 50);
                });
            }

            $('#btn-agregar-producto').on('click', openProductModal);
            $(document).on('keydown', function(event) {
                if (event.key === "Escape") {
                    if ($('#pos-variant-sheet').hasClass('show')) {
                        cerrarPosSheet();
                        event.preventDefault();
                        return;
                    }
                    openProductModal();
                    event.preventDefault();
                }
            });

            // ============================================
            // CATÁLOGO POS DE 3 NIVELES
            // Nivel 1: categoría/familia | Nivel 2: modelo | Nivel 3: presentación
            // ============================================
            const posCatalogo = @json($catalogo_pos);
            const posModelosById = {};
            posCatalogo.forEach(function(modelo) {
                posModelosById[modelo.id] = modelo;
            });

            let currentCategory = 'all';
            let currentSearch = '';

            function normalizePosText(str) {
                return (str || '').toString().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
            }

            function escapePosHtml(str) {
                return $('<div>').text(str == null ? '' : str).html();
            }

            function rangoPreciosModelo(modelo) {
                let min = null;
                let max = null;
                (modelo.variantes || []).forEach(function(variante) {
                    (variante.unidades || []).forEach(function(unidad) {
                        const precio = Number(unidad.precio);
                        if (min === null || precio < min) {
                            min = precio;
                        }
                        if (max === null || precio > max) {
                            max = precio;
                        }
                    });
                });
                return { min: min, max: max };
            }

            function contarOpcionesModelo(modelo) {
                let total = 0;
                (modelo.variantes || []).forEach(function(variante) {
                    total += (variante.unidades || []).length;
                });
                return total;
            }

            function modeloCoincideBusqueda(modelo) {
                if (!currentSearch) {
                    if (currentCategory !== 'all' && String(modelo.categoria_id) !== String(currentCategory)) {
                        return false;
                    }
                    return true;
                }

                // Al buscar se consulta todo el catálogo sin limitar a la categoría activa
                let texto = normalizePosText(modelo.nombre + ' ' + (modelo.categoria_nombre || ''));
                (modelo.variantes || []).forEach(function(variante) {
                    texto += ' ' + normalizePosText(variante.nombre + ' ' + (variante.presentacion || ''));
                    (variante.unidades || []).forEach(function(unidad) {
                        texto += ' ' + normalizePosText(unidad.medida_nombre);
                    });
                });
                return texto.indexOf(currentSearch) !== -1;
            }

            function renderPosCatalogo() {
                const grid = $('#pos-models-grid');
                grid.empty();
                let visibles = 0;

                posCatalogo.forEach(function(modelo) {
                    if (!modeloCoincideBusqueda(modelo)) {
                        return;
                    }

                    const precios = rangoPreciosModelo(modelo);
                    const totalVariantes = (modelo.variantes || []).length;
                    let meta = '';
                    if (modelo.tiene_variantes) {
                        meta = totalVariantes > 1 ? totalVariantes + ' presentaciones' : (modelo.variantes[0].presentacion || '1 presentación');
                    }

                    let precioTexto = '';
                    if (precios.min !== null) {
                        precioTexto = (precios.max !== precios.min ? 'Desde S/ ' : 'S/ ') + precios.min.toFixed(2);
                    }

                    const card = $('<button type="button" class="pos-model-card"></button>')
                        .attr('data-model-id', modelo.id)
                        .append($('<span class="pos-model-name"></span>').text(modelo.nombre))
                        .append($('<span class="pos-model-meta"></span>').text(meta))
                        .append($('<span class="pos-model-price"></span>').text(precioTexto));

                    grid.append(card);
                    visibles++;
                });

                $('#pos-empty-state').toggle(visibles === 0);
            }

            function abrirPosSheet(modelo) {
                $('#pos-sheet-title').text(modelo.nombre);
                $('#pos-sheet-subtitle').text(modelo.categoria_nombre || 'Selecciona una presentación');

                const body = $('#pos-sheet-body').empty();
                const nombreModeloNorm = normalizePosText(modelo.nombre);

                (modelo.variantes || []).forEach(function(variante) {
                    const unidades = variante.unidades || [];
                    if (!unidades.length) {
                        return;
                    }

                    const nombreVarianteNorm = normalizePosText(variante.nombre);
                    const tieneVariasUnidades = unidades.length > 1;

                    unidades.forEach(function(unidad) {
                        const titulo = variante.presentacion || variante.nombre;
                        let subtitulo = '';
                        if (tieneVariasUnidades) {
                            subtitulo = unidad.medida_nombre || '';
                        } else if (variante.presentacion && nombreVarianteNorm.indexOf(nombreModeloNorm) !== 0) {
                            subtitulo = variante.nombre;
                        }

                        const btn = $('<button type="button" class="pos-variant-btn"></button>')
                            .attr('data-model-id', modelo.id)
                            .attr('data-variant-id', variante.id)
                            .attr('data-medida-id', unidad.medida_id);

                        const info = $('<span class="pos-variant-info"></span>')
                            .append($('<span class="pos-variant-name"></span>').text(titulo));
                        if (subtitulo) {
                            info.append($('<span class="pos-variant-sub"></span>').text(subtitulo));
                        }

                        btn.append(info)
                            .append($('<span class="pos-variant-price"></span>').text('S/ ' + Number(unidad.precio).toFixed(2)));

                        body.append(btn);
                    });
                });

                $('#pos-sheet-backdrop, #pos-variant-sheet').addClass('show');
                $('body').addClass('pos-sheet-open');
            }

            function cerrarPosSheet() {
                $('#pos-sheet-backdrop, #pos-variant-sheet').removeClass('show');
                $('body').removeClass('pos-sheet-open');
            }

            function agregarVariantePos(variante, unidad) {
                if (!unidad) {
                    return;
                }

                let nombre = variante.nombre;
                if (variante.presentacion && normalizePosText(nombre).indexOf(normalizePosText(variante.presentacion)) === -1) {
                    nombre += ' (' + variante.presentacion + ')';
                }

                addProductToList(
                    variante.id,
                    nombre,
                    unidad.precio,
                    unidad.medida_id,
                    unidad.factor_conversion || 1,
                    unidad.costo,
                    variante.categoria_id
                );
            }

            renderPosCatalogo();

            // Category filter click handler
            $('.category-chip').on('click', function() {
                $('.category-chip').removeClass('active');
                $(this).addClass('active');
                currentCategory = String($(this).data('filter'));
                renderPosCatalogo();
            });

            // Toggle filter visibility
            $('#toggle-filter-btn').on('click', function() {
                $('#category-filter-wrapper').slideToggle(200);
                $(this).toggleClass('active');
            });

            // Model card click: abre presentaciones o agrega directo si es independiente
            $(document).on('click', '.pos-model-card', function() {
                const modelo = posModelosById[$(this).data('model-id')];
                if (!modelo) {
                    return;
                }

                if (contarOpcionesModelo(modelo) === 1) {
                    const variante = (modelo.variantes || [])[0];
                    const unidad = variante && (variante.unidades || [])[0];
                    if (variante && unidad) {
                        agregarVariantePos(variante, unidad);
                    }
                    return;
                }

                abrirPosSheet(modelo);
            });

            // Presentación/unidad seleccionada desde bottom sheet
            $(document).on('click', '.pos-variant-btn', function() {
                const modelo = posModelosById[$(this).data('model-id')];
                const variantId = $(this).data('variant-id');
                const medidaId = $(this).data('medida-id');
                if (!modelo) {
                    return;
                }

                const variante = (modelo.variantes || []).find(function(v) {
                    return String(v.id) === String(variantId);
                });
                if (!variante) {
                    return;
                }

                const unidad = (variante.unidades || []).find(function(u) {
                    return String(u.medida_id) === String(medidaId);
                }) || (variante.unidades || [])[0];

                if (unidad) {
                    agregarVariantePos(variante, unidad);
                    cerrarPosSheet();
                }
            });

            $('#pos-sheet-close, #pos-sheet-backdrop').on('click', cerrarPosSheet);

            // Product search table
            const prod_table = $('#buscador_productos').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: "{{ route('productos.buscador') }}",
                    type: "GET",
                    data: function(d) {
                        d.busqueda = $('#busqueda').val();
                    }
                },
                columns: [{
                        data: 'prod_id',
                        name: 'prod_id'
                    },
                    {
                        data: 'prod_nombre',
                        name: 'prod_nombre'
                    },
                    {
                        data: 'unidad',
                        name: 'unidad',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'stock',
                        name: 'stock',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'action',
                        name: 'action',
                        orderable: false,
                        searchable: false
                    }
                ],
                language: {
                    paginate: {
                        first: "Primero",
                        last: "Último",
                        next: "Siguiente",
                        previous: "Anterior"
                    },
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "No hay registros disponibles",
                },
                paging: true,
                searching: false,
                responsive: true,
                lengthChange: false,
                autoWidth: false,
                keys: true
            });

            // Initialize KeyTable
            const table = $('#buscador_productos').DataTable();
            const keys = new $.fn.dataTable.KeyTable(table, {
                focus: ':eq(0)',
                keys: {
                    up: 38,
                    down: 40,
                    left: 37,
                    right: 39
                }
            });

            // Add product to list functionality
            function addProductToList(productId, productName, unitPrice, unitId, factorConversion, costo, categoriaId) {
                const existingItem = dtableReque.rows().data().filter(row => row.producto_id == productId && row
                    .unidad_id == unitId)[0];

                if (existingItem) {
                    const newQuantity = existingItem.cantidad + 1;
                    const updatedData = calculateItemValues(newQuantity, unitPrice, factorConversion, costo);
                    updateItem(existingItem, updatedData);
                } else {
                    const itemData = calculateItemValues(1, unitPrice, factorConversion, costo);
                    $.ajax({
                        url: "{{ url('admin/items/store') }}",
                        type: 'POST',
                        data: {
                            producto_id: productId,
                            descripcion: productName,
                            comprobante_id: {{ $comprobante_id }},
                            categoria_id: categoriaId || 0,
                            unidad_id: unitId,
                            tipo_igv_id: {{ session('tipo_igv_id') }},
                            ...itemData
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                dtableReque.ajax.reload(null, false);
                                showProductAddedFeedback(productName);
                            } else {
                                showAlert('Error', 'No se pudo añadir el producto', 'error');
                            }
                        },
                        error: handleAddProductError
                    });
                }
            }

            // Feedback for added products
            function showProductAddedFeedback(productName) {
                const feedback = $(`<div class="alert alert-success alert-dismissible fade show" style="position: fixed; top: 20px; right: 20px; z-index: 9999;">
            <strong>✔ Añadido:</strong> ${productName}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>`);
                $('body').append(feedback);
                setTimeout(() => feedback.alert('close'), 2000);
            }

            // Error handler for adding products
            function handleAddProductError(error) {
                console.error("Error al añadir producto:", error);
                let errorMsg = "No se pudo añadir el producto. ";

                if (error.responseJSON && error.responseJSON.message) {
                    errorMsg += `Detalles: ${error.responseJSON.message}`;
                } else if (error.statusText) {
                    errorMsg += `Error de red: ${error.statusText}`;
                }

                showAlert('Error', errorMsg, 'error');
            }

            // Event listeners for product table
            $('#tabla_items tbody').on('click', '.item_mas, .item_menos', function() {
                const data = dtableReque.row($(this).closest('tr')).data();
                const increment = $(this).hasClass('item_mas') ? 1 : -1;
                const updatedData = calculateItemValues(Math.max(data.cantidad + increment, 1), data
                    .importe, 1, data.costo);
                updateItem(data, updatedData);
            });

            $('#tabla_items tbody').on('click', '.item_elim', function() {
                const row = dtableReque.row($(this).closest('tr'));
                const data = row.data();

                // Remover fila localmente
                row.remove().draw(false);

                // Enviar petición en background
                $.post("{{ url('admin/items/destroy') }}", {
                    comprobante_id: {{ $comprobante_id }},
                    producto_id: data.producto_id
                }).fail(function() {
                    showAlert('Error', 'No se pudo eliminar el item del servidor', 'error');
                });
            });

            // Check if user has permission to edit prices
            const canEditPrices = @json(auth()->user()->can('editar-precios-pos'));
            const requiresAuthorization = @json($pos_autorizacion_precio ?? true);

            // Authorization modal functions
            function showAuthorizationModal(input, currentValue) {
                const productId = input.data('id');
                const fieldType = input.hasClass('rowImporte') ? 'precio' : 'total';

                // Store the specific class we need to target
                const targetClass = input.hasClass('rowImporte') ? 'rowImporte' : 'rowTotal';
                $('#campoAutorizar').val(targetClass);
                $('#productoIdAutorizar').val(productId);
                $('#nuevoValor').val(currentValue);

                // Load predefined authorized users
                $('#usuarioAutorizado').html(`
            <option value="">Seleccionar usuario...</option>
            <option value="admin">Administrador</option>
            <option value="supervisor">Supervisor</option>
        `);

                $('#modalAutorizacion').modal('show');
            }

            // Handle authorization form
            $('#formAutorizacion').on('submit', function(e) {
                e.preventDefault();

                const usuario = $('#usuarioAutorizado').val();
                const password = $('#passwordAutorizacion').val();
                const nuevoValor = parseFloat($('#nuevoValor').val());
                const campo = $('#campoAutorizar').val();
                const productoId = $('#productoIdAutorizar').val();

                // Simple validation (in production, validate against server)
                const validCredentials = {
                    'admin': 'admin123',
                    'supervisor': 'super123'
                };

                if (validCredentials[usuario] && validCredentials[usuario] === password) {
                    // Find the input by product ID and class
                    const input = $(`#tabla_items input.${campo}[data-id="${productoId}"]`);


                    if (input.length > 0) {
                        input.val(nuevoValor);

                        // Mark as authorized and trigger normal change processing
                        input.data('authorized', true);
                        input.trigger('change');
                    }

                    $('#modalAutorizacion').modal('hide');
                    $('#formAutorizacion')[0].reset();
                    showAlert('Autorizado', `Precio modificado por ${usuario}`, 'success', 1000);
                } else {
                    showAlert('Error', 'Credenciales incorrectas', 'error');
                }
            });

            $('#tabla_items tbody').on('change', '.rowTotal, .rowImporte, .rowCant, .medida-select', function(e) {
                // Check if this change is authorized
                const isAuthorized = $(this).data('authorized');

                if (($(this).hasClass('rowImporte') || $(this).hasClass('rowTotal')) &&
                    requiresAuthorization &&
                    !canEditPrices &&
                    !isAuthorized) {

                    e.preventDefault();
                    const currentValue = $(this).val();
                    $(this).blur(); // Remove focus
                    showAuthorizationModal($(this), currentValue);
                    return false;
                }

                // Clear authorization flag after processing
                if (isAuthorized) {
                    $(this).removeData('authorized');
                }

                const row = dtableReque.row($(this).closest('tr'));
                const data = row.data();

                const factor_conversion = 1;
                if ($(this).hasClass('medida-select')) {
                    const nuevaUnidadId = $(this).val();
                    const selectedOption = $(this).find('option:selected');
                    const nuevoPrecio = parseFloat(selectedOption.data('precio'));
                    const nuevoFactor = parseFloat(selectedOption.data('factor'));
                    const nuevoCosto = parseFloat(selectedOption.data('costo'));
                    const updatedData = calculateItemValues(data.cantidad, nuevoPrecio, factor_conversion,
                        nuevoCosto);
                    updatedData.unidad_id = nuevaUnidadId;
                    updateItem(data, updatedData);
                } else {
                    const inputValue = parseFloat($(this).val());
                    if (isNaN(inputValue) || inputValue <= 0) {
                        showAlert('Error', 'El valor debe ser un número positivo.', 'error');
                        $(this).val(data[$(this).hasClass('rowCant') ? 'cantidad' : $(this).hasClass(
                            'rowImporte') ? 'importe' : 'total']);
                        return;
                    }

                    let updatedData;
                    if ($(this).hasClass('rowTotal')) {
                        updatedData = calculateItemValues(data.cantidad, inputValue / data.cantidad,
                            factor_conversion, data.costo);
                    } else if ($(this).hasClass('rowImporte')) {
                        updatedData = calculateItemValues(data.cantidad, inputValue, factor_conversion, data
                            .costo);
                    } else {
                        updatedData = calculateItemValues(inputValue, data.importe, factor_conversion, data
                            .costo);
                    }


                    updateItem(data, updatedData);
                }
            });

            // Search product functionality
            $('#buscar').on('click', function() {
                prod_table.ajax.reload();
            });

            $('#busqueda').keydown(function(event) {
                const keyCode = (event.keyCode ? event.keyCode : event.which);
                if (keyCode == 13) {
                    $('#buscar').trigger('click');
                } else if (keyCode == 40) {
                    keys.focus(table.cell(':eq(0)', ':eq(0)').node());
                    $('#busqueda').blur();
                }
            });

            $('#buscador_productos').on('click', '.btn-select', function() {
                const rowData = prod_table.row($(this).closest('tr')).data();
                const unidadConMenorFactor = rowData.unidades.reduce((min, unidad) =>
                    unidad.factor_conversion < min.factor_conversion ? unidad : min, rowData.unidades[0]
                );

                addProductToList(
                    rowData.prod_id,
                    rowData.prod_nombre,
                    unidadConMenorFactor.precio,
                    unidadConMenorFactor.medida_id,
                    unidadConMenorFactor.factor_conversion,
                    unidadConMenorFactor.costo,
                    rowData.prod_categoria_id,
                );

                $('#modal-producto').modal('hide');
            });

            // Product selection with keyboard
            prod_table.on('key', function(e, datatable, key, cell, originalEvent) {
                if (key == 13) {
                    const rowData = datatable.row(cell.index().row).data();
                    const unidadConMenorFactor = rowData.unidades.reduce((min, unidad) =>
                        unidad.factor_conversion < min.factor_conversion ? unidad : min, rowData
                        .unidades[0]);

                    addProductToList(
                        rowData.prod_id,
                        rowData.prod_nombre,
                        unidadConMenorFactor.precio,
                        unidadConMenorFactor.medida_id,
                        unidadConMenorFactor.factor_conversion,
                        unidadConMenorFactor.costo,
                        rowData.prod_categoria_id,
                    );

                    $('#modal-producto').modal('hide');
                }
                if (key == 27) {
                    $("#busqueda").focus();
                }
            });

            // Initialize Select2 for client selection
            $('#cliente').select2({
                theme: "bootstrap4",
                width: '100%',
                placeholder: 'Buscar cliente...',
                ajax: {
                    url: "{{ route('admin.entidades.select2') }}",
                    type: 'POST',
                    data: function(params) {
                        const tipoDoc = $('#tipo_documento').val();
                        return {
                            q: params.term,
                            entity_type: 'cliente',
                            t: tipoDoc == 1 ? 2 : 1 // Factura=Persona Juridica, Boleta=Persona Natural
                        };
                    },
                    processResults: function(response) {
                        return {
                            results: response.results.map(item => ({
                                id: item.id,
                                text: item.text,
                                ruc: item.ruc,
                                direccion: item.direccion,
                                telefono: item.telefono
                            }))
                        };
                    }
                }
            }).on('select2:select', function(e) {
                const data = e.params.data;
                $('#ruc').val(data.ruc || '');
                $('#domicilio1').val(data.direccion || '');
                $('#telefono_movil_1').val(data.telefono || '');
            });




            // Initialize date picker
            $('#fecha_emision').datepicker({
                format: 'dd/mm/yyyy',
                formatSubmit: 'yyyy-mm-dd hh:mm:ss',
                startDate: '-3d',
                autoclose: true
            }).datepicker("setDate", new Date());

            // Condición de venta: Contado / Crédito y cálculo de vencimiento
            function posCalcularVencimiento() {
                if ($('#condicion_venta').val() !== 'CREDITO') return;
                const picker = $('#fecha_emision').data('datepicker');
                let base = picker ? picker.getFormattedDate('yyyy-mm-dd') : '';
                if (!base) {
                    const hoy = new Date();
                    base = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
                }
                const dias = parseInt($('#dias_credito').val() || '0', 10) || 0;
                const partes = base.split('-').map(Number);
                const fecha = new Date(partes[0], partes[1] - 1, partes[2]);
                if (isNaN(fecha.getTime())) return;
                fecha.setDate(fecha.getDate() + dias);
                const y = fecha.getFullYear();
                const m = String(fecha.getMonth() + 1).padStart(2, '0');
                const d = String(fecha.getDate()).padStart(2, '0');
                $('#fecha_vencimiento').val(y + '-' + m + '-' + d);
            }

            $('#condicion_venta').on('change', function () {
                const esCredito = $(this).val() === 'CREDITO';
                $('.credito-pos-campo').toggle(esCredito);
                if (esCredito) posCalcularVencimiento();
                else $('#fecha_vencimiento').val('');
            });

            $('#dias_credito').on('input change', posCalcularVencimiento);
            $('#fecha_emision').on('changeDate change', posCalcularVencimiento);

            // Agregar indicador de estado de impresora
            if (!document.getElementById('print-status')) {
                const statusBadge =
                    '<span id="print-status" class="badge badge-secondary ml-2">Verificando...</span>';
                $('.card-header h3').first().append(statusBadge);
            }

            // Guardar datos para reintento
            window.lastPrintData = null;

            // Handle comprobante responses
            function handleSuccessResponse(rpta, accion, comp_id) {
                if (accion === 'print') {
                    $.ajax({
                        url: "http://localhost:3000/api/print",
                        type: "POST",
                        data: {
                            datos: JSON.stringify(rpta.datos)
                        },
                        error: function() {
                            showAlert("Error", "No se pudo conectar con la impresora", "error");
                        }
                    });
                } else if (accion === 'pdf') {
                    downloadPdf(comp_id);
                }

                showAlert("Buenas Noticias", rpta.result.message, "success", 3000);
                setTimeout(() => location.reload(true), 3000);
            }

            function handleErrorResponse(rpta, comp_id) {
                // Verificar si realmente es un error o si fue aceptada
                const message = rpta.result.message.toLowerCase();
                const isAccepted = message.includes('aceptada') || message.includes('accepted');

                if (isAccepted) {
                    // Tratar como éxito si fue aceptada
                    showAlert("Documento Procesado", rpta.result.message, "success", 3000);
                    setTimeout(() => location.reload(true), 3000);
                } else {
                    // Mostrar como error real
                    Swal.fire({
                        title: "Algo salió mal",
                        text: rpta.result.message,
                        icon: "warning",
                        showConfirmButton: true,
                        showCancelButton: true,
                        confirmButtonText: 'Reenviar XML',
                        cancelButtonText: 'Cerrar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            resendXml(comp_id);
                        }
                    });
                }
            }

            function handleAjaxError(xhr, status, error, comp_id) {
                let errorMessage = "Error en la conexión";

                if (xhr.responseJSON) {
                    errorMessage = xhr.responseJSON.message || "Error del servidor";
                }

                if (status === "timeout") {
                    errorMessage = "La operación ha excedido el tiempo de espera";
                }

                Swal.fire({
                    title: "Error",
                    text: `${errorMessage}. ¿Desea verificar el estado del comprobante?`,
                    icon: "error",
                    showConfirmButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Verificar Estado',
                    cancelButtonText: 'Cerrar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        checkInvoiceStatus(comp_id);
                    }
                });
            }

            // XML and invoice status functions
            function resendXml(comp_id) {
                $.ajax({
                    url: "{{ url('admin/comprobantes/resendXml') }}",
                    type: "POST",
                    data: {
                        comprobante_id: comp_id
                    },
                    success: function(response) {
                        showAlert(
                            response.success ? "Éxito" : "Error",
                            response.message,
                            response.success ? "success" : "error"
                        );
                    },
                    error: function() {
                        showAlert("Error", "No se pudo reenviar el XML", "error");
                    }
                });
            }

            function checkInvoiceStatus(comp_id) {
                $.ajax({
                    url: "{{ url('admin/comprobantes/checkStatus') }}",
                    type: "POST",
                    data: {
                        comprobante_id: comp_id
                    },
                    success: function(response) {
                        showAlert(
                            response.success ? "Estado del Comprobante" : "Error",
                            response.message,
                            response.success ? "info" : "error"
                        );
                    },
                    error: function() {
                        showAlert("Error", "No se pudo verificar el estado", "error");
                    }
                });
            }

            function downloadPdf(comp_id) {
                const anchor = document.createElement("a");
                anchor.href = `{{ url('admin/ticket/printpdf') }}/${comp_id}`;
                anchor.download = comp_id;
                document.body.appendChild(anchor);
                anchor.click();
                document.body.removeChild(anchor);
            }

            // Save invoice function
            const saveComprobante = (accion) => {
                if (parseFloat($("#table_total").val()) == 0) {
                    showAlert('Error', 'El Total tiene que ser mayor a cero!', 'error');
                    return;
                }
                if (!$("select#cliente option:checked").val()) {
                    showAlert('Error', 'Seleccionar un cliente!', 'error');
                    return;
                }
                if ($("#tipo_documento option:selected").val() == 'Seleccionar') {
                    showAlert('Error', 'Seleccionar un tipo de documento!', 'error');
                    return;
                }

                const comp_id = $("#comprobante_id").val();
                $.ajax({
                    url: "{{ url('admin/comprobantes/store') }}",
                    type: "POST",
                    data: {
                        comprobante_id: comp_id,
                        id_cliente: $("select#cliente option:checked").val(),
                        value_cliente: $("select#cliente option:checked").text(),
                        tipo_documento_id: $("#tipo_documento option:selected").val(),
                        fecha_emision: $("#fecha_emision").data('datepicker').getFormattedDate(
                            'yyyy-mm-dd'),
                        serie: $("#serie").val(),
                        numero: $("#numero").val(),
                        observaciones: $("#observaciones").val(),
                        condicion_venta: $("#condicion_venta").val(),
                        dias_credito: $("#dias_credito").val(),
                        fecha_vencimiento: $("#fecha_vencimiento").val(),
                        detalle: getTableData()
                    },
                    success: function(response) {
                        // Verificar múltiples condiciones de éxito
                        const isSuccess = response.success ||
                            response.result?.success ||
                            (response.result?.message && response.result.message.toLowerCase()
                                .includes('aceptada'));

                        if (isSuccess) {
                            handleSuccessResponse(response, accion, comp_id);
                        } else {
                            handleErrorResponse(response, comp_id);
                        }
                    },
                    error: function(xhr, status, error) {
                        handleAjaxError(xhr, status, error, comp_id);
                    }
                });
            };
            // Función para obtener datos de la tabla
            function getTableData() {
                return dtableReque.rows().data().toArray();
            }

            // Event handlers for save buttons
            $("#cpguarda_print").click(() => saveComprobante('print'));
            $("#cpguarda_pdf").click(() => saveComprobante('pdf'));

            // Realtime product search with debounce (catálogo POS)
            let searchTimeout;
            $('[data-search]').on('input', function() {
                const searchTerm = normalizePosText($(this).val());

                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentSearch = searchTerm;
                    renderPosCatalogo();
                }, 200);
            });

            // Handle document type change
            $('#tipo_documento').change(function() {
                const tdoc = $(this).val();
                const newOption = new Option(tdoc != 1 ? 'CLIENTES VARIOS' : 'Seleccione', tdoc != 1 ? 1 :
                    '', false, false);
                $('#cliente').empty().append(newOption).trigger('change');
                $('#serie').val($(this).find(':selected').data('serie'));
                $.post("{{ url('admin/series/selecMaximoNumero') }}", {
                        tipo_documento_id: tdoc,
                        almacen_id: {{ Session::get('almacen') }}
                    },
                    rpta => $('#numero').val(rpta)
                );

                // Reinicializar Select2 para aplicar nuevo filtro
                $('#cliente').select2('destroy').select2({
                    theme: "bootstrap4",
                    width: '100%',
                    placeholder: 'Buscar cliente...',
                    ajax: {
                        url: "{{ route('admin.entidades.select2') }}",
                        type: 'POST',
                        data: function(params) {
                            return {
                                q: params.term,
                                entity_type: 'cliente',
                                t: tdoc == 1 ? 2 : 1
                            };
                        },
                        processResults: function(response) {
                            return {
                                results: response.results.map(item => ({
                                    id: item.id,
                                    text: item.text,
                                    ruc: item.ruc,
                                    direccion: item.direccion,
                                    telefono: item.telefono
                                }))
                            };
                        }
                    }
                }).on('select2:select', function(e) {
                    const data = e.params.data;
                    $('#ruc').val(data.ruc || '');
                    $('#domicilio1').val(data.direccion || '');
                    $('#telefono_movil_1').val(data.telefono || '');
                });
            });
        });
    </script>
    <script src="{{ asset('js/print-client.js') }}"></script>
@stop
