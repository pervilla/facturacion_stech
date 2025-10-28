<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Inventario - {{ $inventario->codigo }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #333;
            padding-bottom: 20px;
        }
        
        .header h1 {
            margin: 0;
            font-size: 24px;
            color: #2c3e50;
        }
        
        .header h2 {
            margin: 5px 0;
            font-size: 18px;
            color: #7f8c8d;
        }
        
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        
        .info-box {
            flex: 1;
            margin-right: 20px;
        }
        
        .info-box:last-child {
            margin-right: 0;
        }
        
        .info-box h3 {
            margin: 0 0 10px 0;
            font-size: 14px;
            color: #2c3e50;
            border-bottom: 1px solid #bdc3c7;
            padding-bottom: 5px;
        }
        
        .info-item {
            margin-bottom: 5px;
        }
        
        .info-label {
            font-weight: bold;
            display: inline-block;
            width: 120px;
        }
        
        .summary-stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 11px;
            color: #7f8c8d;
            text-transform: uppercase;
        }
        
        .table-container {
            margin-bottom: 30px;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 15px;
            border-bottom: 1px solid #bdc3c7;
            padding-bottom: 5px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        th, td {
            border: 1px solid #bdc3c7;
            padding: 8px;
            text-align: left;
        }
        
        th {
            background-color: #34495e;
            color: white;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        
        td {
            font-size: 11px;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .diferencia-positiva {
            color: #27ae60;
            font-weight: bold;
        }
        
        .diferencia-negativa {
            color: #e74c3c;
            font-weight: bold;
        }
        
        .diferencia-exacta {
            color: #7f8c8d;
        }
        
        .footer {
            margin-top: 50px;
            border-top: 1px solid #bdc3c7;
            padding-top: 20px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            text-align: center;
            width: 200px;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 5px;
            font-size: 11px;
        }
        
        @media print {
            body {
                margin: 0;
            }
            
            .no-print {
                display: none;
            }
            
            .page-break {
                page-break-before: always;
            }
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        .print-button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">
        <i class="fas fa-print"></i> Imprimir
    </button>

    <div class="header">
        <h1>REPORTE DE INVENTARIO</h1>
        <h2>{{ $inventario->nombre }}</h2>
        <p>{{ $inventario->codigo }}</p>
    </div>

    <div class="info-section">
        <div class="info-box">
            <h3>Información General</h3>
            <div class="info-item">
                <span class="info-label">Almacén:</span>
                {{ $inventario->almacen->alm_nombre }}
            </div>
            <div class="info-item">
                <span class="info-label">Responsable:</span>
                {{ $inventario->usuario->name }}
            </div>
            <div class="info-item">
                <span class="info-label">Estado:</span>
                {{ ucfirst(str_replace('_', ' ', $inventario->estado)) }}
            </div>
        </div>
        
        <div class="info-box">
            <h3>Fechas</h3>
            <div class="info-item">
                <span class="info-label">Inicio:</span>
                {{ $inventario->fecha_inicio->format('d/m/Y H:i') }}
            </div>
            @if($inventario->fecha_finalizacion)
            <div class="info-item">
                <span class="info-label">Finalización:</span>
                {{ $inventario->fecha_finalizacion->format('d/m/Y H:i') }}
            </div>
            <div class="info-item">
                <span class="info-label">Duración:</span>
                {{ $inventario->duracion }}
            </div>
            @endif
        </div>
    </div>

    <div class="summary-stats">
        <div class="stat-item">
            <div class="stat-number">{{ $inventario->total_productos }}</div>
            <div class="stat-label">Total Productos</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">{{ $inventario->productos_contados }}</div>
            <div class="stat-label">Contados</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">{{ $inventario->detallesConDiferencias->count() }}</div>
            <div class="stat-label">Con Diferencias</div>
        </div>
        <div class="stat-item">
            <div class="stat-number">{{ $inventario->porcentaje_avance }}%</div>
            <div class="stat-label">Completado</div>
        </div>
    </div>

    @if($inventario->detallesConDiferencias->count() > 0)
    <div class="table-container">
        <div class="section-title">Productos con Diferencias</div>
        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Producto</th>
                    <th class="text-center">Stock Sistema</th>
                    <th class="text-center">Stock Físico</th>
                    <th class="text-center">Diferencia</th>
                    <th class="text-right">Costo Unit.</th>
                    <th class="text-right">Valor Diferencia</th>
                    <th>Observaciones</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inventario->detallesConDiferencias as $detalle)
                <tr>
                    <td>{{ $detalle->producto_codigo }}</td>
                    <td>{{ $detalle->producto_nombre }}</td>
                    <td class="text-center">{{ $detalle->stock_sistema }}</td>
                    <td class="text-center">{{ $detalle->stock_fisico }}</td>
                    <td class="text-center">
                        <span class="@if($detalle->diferencia > 0) diferencia-positiva @elseif($detalle->diferencia < 0) diferencia-negativa @else diferencia-exacta @endif">
                            @if($detalle->diferencia > 0) +{{ $detalle->diferencia }} @else {{ $detalle->diferencia }} @endif
                        </span>
                    </td>
                    <td class="text-right">S/ {{ number_format($detalle->costo_unitario, 2) }}</td>
                    <td class="text-right">
                        <span class="@if($detalle->valor_diferencia > 0) diferencia-positiva @elseif($detalle->valor_diferencia < 0) diferencia-negativa @else diferencia-exacta @endif">
                            S/ {{ number_format($detalle->valor_diferencia, 2) }}
                        </span>
                    </td>
                    <td>{{ $detalle->observaciones ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr style="background-color: #f8f9fa; font-weight: bold;">
                    <td colspan="6" class="text-right">TOTAL VALOR DIFERENCIAS:</td>
                    <td class="text-right">
                        <span class="@if($inventario->valor_diferencia_total > 0) diferencia-positiva @elseif($inventario->valor_diferencia_total < 0) diferencia-negativa @else diferencia-exacta @endif">
                            S/ {{ number_format($inventario->valor_diferencia_total, 2) }}
                        </span>
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
    @endif

    @if($inventario->observaciones)
    <div class="table-container">
        <div class="section-title">Observaciones</div>
        <p style="background-color: #f8f9fa; padding: 15px; border-radius: 5px; margin: 0;">
            {{ $inventario->observaciones }}
        </p>
    </div>
    @endif

    <div class="footer">
        <div class="signature-box">
            <div class="signature-line">
                Responsable del Inventario<br>
                {{ $inventario->usuario->name }}
            </div>
        </div>
        
        <div class="signature-box">
            <div class="signature-line">
                Supervisor<br>
                Nombre y Firma
            </div>
        </div>
        
        <div class="signature-box">
            <div class="signature-line">
                Gerencia<br>
                Nombre y Firma
            </div>
        </div>
    </div>

    <div style="margin-top: 30px; text-align: center; font-size: 10px; color: #7f8c8d;">
        Reporte generado el {{ now()->format('d/m/Y H:i:s') }}
    </div>

    <script>
        // Auto-imprimir si se especifica en la URL
        if (window.location.search.includes('print=true')) {
            window.onload = function() {
                window.print();
            };
        }
    </script>
</body>
</html>
