<html>
<?php
use SimpleSoftwareIO\QrCode\Facades\QrCode;
$svgLogo = '';
$svgContent = '';
$base64Svg = 'data:image/svg+xml;base64,' . base64_encode($svgContent);
$base64Logo = 'data:image/svg+xml;base64,' . base64_encode($svgLogo);
?>

<head>
    <style>
        @page {
            margin: 0% !important;
        }

        .bgfactura {
            background-size: cover;
            height: 100%;
            width: 100%;
        }
        *,
        ::after,
        ::before {
            font-family: "Source Sans Pro", "Segoe UI", "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
            font-weight: 350;
        }

        h5 {
            margin-top: 0;
            margin-bottom: .5rem;
            margin-bottom: .5rem;
            font-family: inherit;
            font-weight: 500;
            line-height: 1.2;
            color: inherit;
            font-size: 1.25rem;
        }

        .row {
            display: -ms-flexbox;
            display: flex;
            -ms-flex-wrap: wrap;
            flex-wrap: wrap;
            margin-right: 17.5px;
            margin-left: 17.5px;
        }

        .card {
    position: relative;
    border: 2px solid rgba(0, 174, 239, 1); /* #00aeef en RGBA */
    border-radius: 6px;
    margin-bottom: 1rem;
}

        .card-body {
            -ms-flex: 1 1 auto;
            flex: 1 1 auto;
            min-height: 1px;
            padding: 1.25rem;
        }

        .card-header {
    padding: .75rem 1.25rem;
    margin-bottom: 0;
    background-color: rgba(33, 65, 149, 1); /* #214195 en RGBA (opaco) */
    border-bottom: 1px solid rgba(0, 174, 239, 1); /* #00aeef en RGBA (opaco) */
    border-radius: calc(.25rem - 0) calc(.25rem - 0) 0 0;
    position: relative;
    border-top-left-radius: .25rem;
    border-top-right-radius: .25rem;
    color: white; /* Texto blanco para mejor contraste */
}

.card-footer {
    padding: .75rem 1.25rem;
    background-color: rgba(33, 65, 149, 1); /* Fondo azul oscuro (sin transparencia) */
    border-top: 1px solid rgba(0, 174, 239, 1); /* Borde superior azul claro */
    border-radius: 0 0 calc(.25rem - 0) calc(.25rem - 0);
    color: white; /* Texto en blanco para contraste (opcional) */
}

        .bg-secondary {
            background-color: #6c757d !important;
        }

        .mr-4 {
            margin-right: 1.5rem !important;
        }

        .p-2 {
            padding: .5rem !important;
        }

        .text-center {
            text-align: center !important;
        }

        .text-bold {
            font-weight: bold;
        }


        .mb-1 {
            margin-bottom: .25rem !important;
        }

        table {
            font-size: 0.75rem;
        }

        .color-gris {
            color: #fff;
            background-color: #6c757d;
        }

        .color-blanco {
            color: #495057;
            background-color: #fff;
        }

        .tr-inicio {
            padding: 0.375rem 0.75rem;
            border-top-left-radius: 6px;
            border-bottom-left-radius: 6px;
            border-color: #6c757d;
            -webkit-print-color-adjust: exact;
            box-shadow: inset 0 0 0 transparent;
        }

        .tr-fin {
            padding: 0.375rem 0.75rem;
            border-top-right-radius: 6px;
            border-bottom-right-radius: 6px;
            border-right: 1px solid #ced4da;
            border-bottom: 1px solid #ced4da;
            border-top: 1px solid #ced4da;
            -webkit-print-color-adjust: exact;
            box-shadow: inset 0 0 0 transparent;
        }

        .tr-medio {
            padding: 0.375rem 0.75rem;
            line-height: 1.5;
            border-bottom: 1px solid #ced4da;
            border-top: 1px solid #ced4da;
            box-shadow: inset 0 0 0 transparent;
        }

        .col1 {
            width: 10%;
        }

        .col2 {
            width: 20%;
        }

        .col3 {
            width: 30%;
        }

        .col4 {
            width: 40%;
        }

        .col5 {
            width: 50%;
        }

        .col6 {
            width: 60%;
        }

        .col7 {
            width: 70%;
        }

        .col8 {
            width: 80%;
        }

        .col9 {
            width: 90%;
        }

        .tablefact {
    display: table;
    border-collapse: separate;
    box-sizing: border-box;
    text-indent: initial;
    line-height: normal;
    font-weight: normal;
    font-size: 12px; /* Tamaño de fuente reducido (antes era 'medium') */
    font-style: normal;
    color: -internal-quirk-inherit;
    text-align: start;
    border-spacing: 2px;
    border-color: gray;
    white-space: normal;
    font-variant: normal;
    border-collapse: collapse !important;
    width: 100%;
    margin-bottom: 1rem;
    color: #212529;
    background-color: transparent;
    font-family: "Source Sans Pro", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol";
}

        .theadfact {}

        .thead-dark {
            color: #fff;
            background-color: #212529;
            border-color: #383f45;
        }

        .table td {
            padding: .75rem;
            vertical-align: top;
            border-top: 1px solid #dee2e6;
        }

        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(0, 0, 0, .05);
        }

        .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }


        p {
            margin-top: 0;
            margin-bottom: 1rem;
            orphans: 3;
            widows: 3;
        }

        .text-right {
            text-align: right !important;
        }

        .text-success {
            color: #28a745 !important;
        }
    </style>
</head>

<body>
    <img src="{{ $base64Svg }}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;">
    <div class="">
        <table cellpadding="0" cellspacing="0" width='100%'>
            <tr>
                <td width="20" style="padding-left: 15px">
                    <img style="width:350px!important;" alt="" src="{{ $base64Logo }}" />
                </td>
                <td width="10"></td>
                <td width="30" class="text-right" style="padding-top: 15px; padding-right: 15px;">
                    <div class="card">
                        <div class="card-header text-center p-2">
                            <h5 class="m-0">R.U.C. {{ $empresa->ruc }}</h5>
                        </div>
                        <div class="card-body text-center p-2"
                            style="border-right: 1px solid #ced4da; border-left: 1px solid #ced4da;">
                            <strong>{{ $documento }}</strong>
                        </div>
                        <div class="card-footer text-center p-2 ">
                            <strong>{{ TRIM($comprobante->serie) . '-' . str_pad($comprobante->numero, 6, '0', STR_PAD_LEFT) }}</strong>
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>
    <div class="row mb-1 m-0">
        <table cellpadding="0" cellspacing="0" width='100%'>
            <tr>
                <td colspan="2" class="text-bold">{{ $empresa->empresa }}</td>
                <td class="text-right">Página 1/1</td>
            </tr>
            <tr>
                <td>Domicilio Fiscal</td>
                <td>: {{ $empresa->domicilio_fiscal }}</td>
                <td class="text-right">{{ gmdate('d/m/Y', strtotime($comprobante->fecha_de_emision)) }}</td>
            </tr>
            <tr>
                <td>Dirección Tienda</td>
                <td>: {{ $local->alm_direccion }}</td>
                <td></td>
            </tr>
            <tr>
                <td>Teléfono Tienda</td>
                <td>: {{ $local->alm_telefono }}</td>
                <td></td>
            </tr>
        </table>
    </div>

    <div class="row mb-1 m-0 ">
        <table cellpadding="0" cellspacing="0" width='100%'>
            <tr>
                <td class="tr-inicio col1 color-gris">CLIENTE</td>
                <td class="tr-medio col6 color-blanco">{{ trim($comprobante->razon_social) }}</td>
                <td class="tr-medio col1 color-gris">R.U.C.</td>
                <td class="tr-fin col1 color-blanco">{{ $comprobante->ruc }}</td>
            </tr>
        </table>
    </div>
    <div class="row mb-1 m-0 ">
        <table cellpadding="0" cellspacing="0" width='100%'>
            <tr>
                <td class="tr-inicio col1 color-gris">DIRECCION</td>
                <td class="tr-fin col9 color-blanco">{!! trim($direccion) !!}</td>
            </tr>
        </table>
    </div>

    <div class="row mb-1 m-0">
        <table cellpadding="0" cellspacing="0" width='100%'>
            <tr>
                <td class="tr-inicio col2 color-gris">CONDICION PAGO</td>
                <td class="tr-medio col2 color-blanco">{{ trim($comprobante->condicion_venta) }}</td>
                <td class="tr-medio col1 color-gris">MONEDA</td>
                <td class="tr-medio col2 color-blanco">{{ $comprobante->moneda }}</td>
                <td class="tr-medio col1 color-gris">VENDEDOR</td>
                <td class="tr-fin col2 color-blanco">{{ $comprobante->empleado_insert }}</td>
            </tr>
        </table>
    </div>
    <div class="row mb-1 m-0">

        <div class="table-responsive">
            <table class="tablefact custom-table m-0 table-striped">
                <thead class="thead-dark">
                    <tr>
                        <th>ID</th>
                        <th>Descripción</th>
                        <th>Cantidad</th>
                        <th>Und.</th>
                        <th>Precio</th>
                        <th>Sub Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($detalle as $elemento)
                        <tr>
                            <td>#{{ $elemento->producto_id }}</td>
                            <td>
                                {{ $elemento->descripcion }}

                            </td>
                            <td class="text-center">{{ $elemento->cantidad }}</td>
                            <td class="m-0 text-center">
                                {{ $elemento->medida_codigo_unidad }}
                            </td>
                            <td class="text-right">
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($elemento->precio_base, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}
                            </td>
                            <td class="text-right">
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($elemento->total, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="3">
                            @php
                                $cadena =
                                    $empresa->ruc .
                                    '|0' .
                                    $comprobante->tipo_documento_id .
                                    '|' .
                                    TRIM($comprobante->serie) .
                                    '|' .
                                    str_pad($comprobante->numero, 8, '0', STR_PAD_LEFT) .
                                    '|' .
                                    number_format(
                                        (float) round($comprobante->total_igv, 2, PHP_ROUND_HALF_DOWN),
                                        2,
                                        '.',
                                        ',',
                                    ) .
                                    '|' .
                                    number_format(
                                        (float) round($comprobante->total_a_pagar, 2, PHP_ROUND_HALF_DOWN),
                                        2,
                                        '.',
                                        ',',
                                    ) .
                                    '|' .
                                    date('Y-m-d', strtotime($comprobante->fecha_de_emision)) .
                                    '|' .
                                    $comprobante->codigo .
                                    '|' .
                                    $comprobante->ruc .
                                    '|' .
                                    $comprobante->des_sunat;
                                $qrcode = base64_encode(
                                    QrCode::format('svg')->size(100)->errorCorrection('H')->generate($cadena),
                                );
                            @endphp
                            <img src="data:image/png;base64,{{ $qrcode }}">
                        </td>
                        <td colspan="2">
                            <p>
                                Total Gravado<br>
                                Total Exonerado<br>
                                Total Inafecto<br>
                                IGV<br>
                            </p>
                            <h5 class="text-success"><strong>Total</strong></h5>
                        </td>
                        <td>
                            <p class="text-right">
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($comprobante->total_gravada, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}<br>
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($comprobante->total_exonerada, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}<br>
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($comprobante->total_inafecta, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}<br>
                                {{ $comprobante->simbolo }}.{{ number_format((float) round($comprobante->total_igv, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}<br>
                            </p>
                            <h5 class="text-success text-right">
                                <strong>{{ $comprobante->simbolo }}.{{ number_format((float) round($comprobante->total_a_pagar, 2, PHP_ROUND_HALF_DOWN), 2, '.', ',') }}</strong>
                            </h5>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

    </div>

    <div class="row">
        {{ $comprobante->des_sunat }}
    </div>

    </div>
</body>

</html>
