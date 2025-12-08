<style>
    @media print {
        .page-break {
            display: block;
            page-break-before: always;
        }
    }

    #invoice-POS {
        padding: 0mm;
        margin: 0 auto;
        font-family: monospace;
        /* Fixed font family syntax */
        font-size: 12px;
        /* Adjusted size for better readability */
        line-height: 1.2em;
        width: 80mm;
        /* Standard thermal printer width */
        background: #FFF;
    }

    #invoice-POS ::selection {
        background: #f31544;
        color: #FFF;
    }

    #invoice-POS ::moz-selection {
        background: #f31544;
        color: #FFF;
    }

    #invoice-POS h1 {
        font-size: 1.5em;
        color: #222;
    }

    #invoice-POS h2 {
        font-size: .9em;
    }

    #invoice-POS h3 {
        font-size: 1.2em;
        font-weight: 300;
        line-height: 2em;
    }

    #invoice-POS p {
        font-size: .7em;
        color: #666;
        line-height: 1.2em;
    }

    #invoice-POS #top,
    #invoice-POS #mid,
    #invoice-POS #bot {
        /* Targets all id with 'col-' */
        border-bottom: 1px solid #EEE;
    }

    #invoice-POS #top {
        min-height: 100px;
    }

    #invoice-POS #mid {
        min-height: 80px;
    }

    #invoice-POS #bot {
        min-height: 50px;
    }

    #invoice-POS #top .logo {
        height: 60px;
        width: 60px;
        background: url({{ asset('imagen/logo.jpg') }}) no-repeat;
        background-size: 60px 60px;
    }

    #invoice-POS .clientlogo {
        float: left;
        height: 60px;
        width: 60px;
        background: url({{ asset('imagen/logo.jpg') }}) no-repeat;
        background-size: 60px 60px;
        border-radius: 50px;
    }

    #invoice-POS .info {
        display: block;
        margin-left: 0;
    }

    #invoice-POS .title {
        float: right;
    }

    #invoice-POS .title p {
        text-align: right;
    }

    #invoice-POS table {
        width: 100%;
        border-collapse: collapse;
    }

    #invoice-POS .tabletitle {
        font-size: .5em;
        background: #EEE;
    }

    #invoice-POS .service {
        border-bottom: 1px solid #EEE;
    }

    #invoice-POS .item {
        width: 24mm;
    }

    #invoice-POS .itemtext {
        font-size: .5em;
    }

    #invoice-POS #legalcopy {
        margin-top: 5mm;
    }
</style>

<div id="invoice-POS">

    <center id="top">
        <div class="logo"></div>
        <div class="info">
            <h2>{{ $empresa->empresa }}</h2>
            <p>
                RUC: {{ $empresa->ruc }}<br>
                {{ $empresa->domicilio_fiscal }}<br>
                {{ $empresa->telefono_movil }}<br>
                {{ $empresa->departamento }} - {{ $empresa->provincia }} - {{ $empresa->distrito }}
            </p>
        </div><!--End Info-->
    </center><!--End InvoiceTop-->

    <div id="mid">
        <div class="info">
            <p>
                ------------------------------------------<br>
                {{ $documento }}<br>
                {{ $comprobante->serie }}-{{ $comprobante->numero }}<br>
                ------------------------------------------<br>
                Fecha Emisión: {{ \Carbon\Carbon::parse($comprobante->fecha_de_emision)->format('d-m-Y') }}<br>
                Responsable: {{ $comprobante->empleado_insert }}<br>
                ------------------------------------------<br>
                Cliente: {{ $comprobante->razon_social }}<br>
                {{ $tipoDoc }}<br>
                {{ $direccion }}<br>
                ------------------------------------------<br>
            </p>
        </div>
    </div><!--End Invoice Mid-->

    <div id="bot">
        <div id="table">
            <table>
                <tr class="tabletitle">
                    <td class="item">
                        <h2>Item</h2>
                    </td>
                    <td class="Hours">
                        <h2>Cant.</h2>
                    </td>
                    <td class="Rate">
                        <h2>P.U.</h2>
                    </td>
                    <td class="Rate">
                        <h2>Total</h2>
                    </td>
                </tr>

                @foreach ($detalle as $item)
                    <tr class="service">
                        <td class="tableitem">
                            <p class="itemtext">{{ $item->descripcion }}</p>
                        </td>
                        <td class="tableitem">
                            <p class="itemtext">{{ $item->cantidad }}</p>
                        </td>
                        <td class="tableitem">
                            <p class="itemtext">{{ number_format($item->precio_base, 2) }}</p>
                        </td>
                        <td class="tableitem">
                            <p class="itemtext">{{ number_format($item->total, 2) }}</p>
                        </td>
                    </tr>
                @endforeach

                <tr class="tabletitle">
                    <td></td>
                    <td></td>
                    <td class="Rate">
                        <h2>Total</h2>
                    </td>
                    <td class="payment">
                        <h2>{{ $comprobante->simbolo }} {{ number_format($comprobante->total_a_pagar, 2) }}</h2>
                    </td>
                </tr>

            </table>
        </div><!--End Table-->

        <div id="legalcopy">
            <p class="legal"><strong>GRACIAS POR SU COMPRA!</strong><br>
                Representación impresa de la Obigado a ser Emisor Electrónico mediante la Resolución de Superintendecia
                N° 155-2017/SUNAT-Anexo IV
            </p>
        </div>

        @if ($comprobante->tipo_documento_id == 1 || $comprobante->tipo_documento_id == 3)
            <center>
                @php
                    $cadena =
                        $empresa->ruc .
                        '|' .
                        $comprobante->tipo_documento_id .
                        '|' .
                        $comprobante->serie .
                        '|' .
                        $comprobante->numero .
                        '|' .
                        $comprobante->total_igv .
                        '|' .
                        $comprobante->total_a_pagar .
                        '|' .
                        $comprobante->fecha_de_emision .
                        '|' .
                        $comprobante->tipo_documento_id .
                        '|' .
                        $comprobante->ruc .
                        '|';
                    $qrcode = base64_encode(QrCode::format('svg')->size(100)->errorCorrection('H')->generate($cadena));
                @endphp
                <img src="data:image/svg+xml;base64,{{ $qrcode }}" style="height: 100px; width: 100px;">
            </center>
        @endif

    </div><!--End InvoiceBot-->
</div><!--End Invoice-->
