<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobantes Fallidos SUNAT</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            margin: 0;
            font-size: 24px;
        }

        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }

        .content {
            padding: 30px;
        }

        .alert {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }

        .summary {
            background-color: #f8f9fa;
            border-radius: 6px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .summary h2 {
            margin-top: 0;
            color: #495057;
            font-size: 18px;
        }

        .error-group {
            margin-bottom: 15px;
            padding: 10px;
            background: white;
            border-radius: 4px;
            border-left: 3px solid #e74c3c;
        }

        .error-group strong {
            color: #e74c3c;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th {
            background-color: #495057;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            font-size: 13px;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }

        .badge-factura {
            background-color: #007bff;
            color: white;
        }

        .badge-boleta {
            background-color: #28a745;
            color: white;
        }

        .error-text {
            color: #dc3545;
            font-size: 12px;
            max-width: 300px;
            word-wrap: break-word;
        }

        .footer {
            background-color: #f8f9fa;
            padding: 20px;
            text-align: center;
            color: #6c757d;
            font-size: 12px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 15px;
        }

        .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>⚠️ Comprobantes Fallidos SUNAT</h1>
            <p>Reporte de comprobantes que no pudieron ser enviados</p>
        </div>

        <div class="content">
            <div class="alert">
                <strong>⚠️ Atención:</strong> Se encontraron <strong>{{ $totalFallidos }}</strong> comprobante(s) que no
                pudieron ser enviados a SUNAT en las últimas 24 horas.
            </div>

            <div class="summary">
                <h2>📊 Resumen por Tipo de Error</h2>
                @foreach ($agrupadosPorError as $error => $cantidad)
                    <div class="error-group">
                        <strong>{{ $cantidad }} comprobante(s):</strong> {{ $error }}
                    </div>
                @endforeach
            </div>

            <h2 style="color: #495057; margin-top: 30px;">📋 Detalle de Comprobantes</h2>

            <table>
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Serie-Número</th>
                        <th>Cliente</th>
                        <th>Monto</th>
                        <th>Fecha Emisión</th>
                        <th>Error</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($comprobantes as $comprobante)
                        <tr>
                            <td>
                                <span
                                    class="badge {{ $comprobante->tipo_documento_id == 1 ? 'badge-factura' : 'badge-boleta' }}">
                                    {{ $comprobante->tipoDocumento->descripcion ?? 'N/A' }}
                                </span>
                            </td>
                            <td><strong>{{ $comprobante->serie }}-{{ $comprobante->numero }}</strong></td>
                            <td>{{ $comprobante->entidadComercial->razon_social ?? 'Cliente no disponible' }}</td>
                            <td>S/ {{ number_format($comprobante->total_a_pagar, 2) }}</td>
                            <td>{{ \Carbon\Carbon::parse($comprobante->fecha_de_emision)->format('d/m/Y') }}</td>
                            <td class="error-text">{{ $comprobante->des_sunat ?? 'Sin descripción' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="text-align: center; margin-top: 30px;">
                <a href="{{ url('/admin/comprobantes/monitor') }}" class="btn">
                    Ver Panel de Monitoreo
                </a>
            </div>
        </div>

        <div class="footer">
            <p>Este es un correo automático generado por el sistema de facturación.</p>
            <p>Fecha de generación: {{ now()->format('d/m/Y H:i:s') }}</p>
        </div>
    </div>
</body>

</html>
