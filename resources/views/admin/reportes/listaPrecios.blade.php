<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <title>Lista Precios {{ $local }} {{ date('d-m-Y') }}</title>
   <style>
        @page { margin: 10px; }
        body { 
            margin: 0;
            padding: 10px;
            font-family: monospace; 
            font-size: 12px; 
            line-height: 1.3; 
        }
        .page-break { page-break-after: always; }
        .bg { background-color: #E7E9EB; }
        .bgt { background-color: #000000; color: #FFFFFF; }
        table { 
            width: 100%; 
            border-collapse: collapse;
            table-layout: fixed;
        }
        th, td { 
            border: 1px solid #000; 
            padding: 3px;
            word-wrap: break-word;
        }
        .container-columns {
            width: 100%;
            display: block;
        }
        .column-wrapper {
            display: flex;
            width: 100%;
        }
        .column {
            width: 48%;
            float: left;
            margin-right: 2%;
        }
        .column:last-child {
            margin-right: 0;
        }
        .titulo-letra { 
            font-weight: bold; 
            background-color: #f0f0f0; 
        }
        .clearfix::after {
            content: "";
            clear: both;
            display: table;
        }
    </style>
</head>
<body>
    @php
        // Función para imprimir cada página
        function imprimirPagina($productosPagina, $local, $fecha, $pagina) {
            $cantidad = count($productosPagina);
            $mitad = ceil($cantidad / 2);
            
            echo "<div class='container-columns'>";
            echo "<div style='text-align: center; margin-bottom: 10px;'>";
            echo "<b>LISTA DE PRECIOS $local</b>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;";
            echo "Fecha Impresión: $fecha - PÁGINA <b>$pagina</b>";
            echo "</div>";
            
            echo "<div class='column-wrapper clearfix'>";
            
            // Columna izquierda
            echo "<div class='column'>";
            echo "<table>";
            echo "<thead><tr class='bgt'><th width='70%'>ARTICULO</th><th width='10%'>UND</th><th width='20%'>PRECIO</th></tr></thead>";
            echo "<tbody>";
            
            for($i = 0; $i < $mitad; $i++) {
                if($productosPagina[$i]['tipo'] === 'titulo') {
                    echo "<tr><th colspan='3' align='left' class='titulo-letra'>" . $productosPagina[$i]["contenido"] . "</th></tr>";
                } else {
                    echo "<tr>";

                    echo "<td>" . htmlspecialchars(substr($productosPagina[$i]["nombre"], 0, 34) ?? '') . "</td>";
                    echo "<td>" . htmlspecialchars($productosPagina[$i]["unidad"] ?? '') . "</td>";
                    echo "<td align='right'>" . htmlspecialchars($productosPagina[$i]["precio"] ?? '0.00') . "</td>";
                    echo "</tr>";
                }
            }
            
            echo "</tbody>";
            echo "</table>";
            echo "</div>";
            
            // Columna derecha
            echo "<div class='column'>";
            echo "<table>";
            echo "<thead><tr class='bgt'><th width='70%'>ARTICULO</th><th width='10%'>UND</th><th width='20%'>PRECIO</th></tr></thead>";
            echo "<tbody>";
            
            for($i = $mitad; $i < $cantidad; $i++) {
                if($productosPagina[$i]['tipo'] === 'titulo') {
                    echo "<tr><th colspan='3' align='left' class='titulo-letra'>" . $productosPagina[$i]["contenido"] . "</th></tr>";
                } else {
                    echo "<tr>";

                    echo "<td>" . htmlspecialchars(substr($productosPagina[$i]["nombre"], 0, 34) ?? '') . "</td>";
                    echo "<td>" . htmlspecialchars($productosPagina[$i]["unidad"] ?? '') . "</td>";
                    echo "<td align='right'>" . htmlspecialchars($productosPagina[$i]["precio"] ?? '0.00') . "</td>";
                    echo "</tr>";
                }
            }
            
            echo "</tbody>";
            echo "</table>";
            echo "</div>";
            
            echo "</div>"; // Cierre de column-wrapper
            echo "</div>"; // Cierre de container-columns
            
            if($pagina >= 1) {
                echo "<div class='page-break'></div>";
            }
        }

        // Procesamiento de los productos
        $productosOrdenados = [];
        $letra_actual = '';
        
        foreach($productos as $producto) {
            $nombreProducto = trim($producto->prod_nombre);
            $letra_producto = strtoupper(substr($nombreProducto, 0, 1));
            
            // Agregar título de letra si cambió
            if($letra_producto != $letra_actual) {
                $letra_actual = $letra_producto;
                $productosOrdenados[] = [
                    'tipo' => 'titulo',
                    'contenido' => $letra_actual
                ];
            }
            
            // Agregar producto
            $unidad = $producto->unidades->first();
            $productosOrdenados[] = [
                'tipo' => 'producto',
                'codigo' => $producto->prod_codigo,
                'nombre' => $nombreProducto,
                'unidad' => optional($unidad)->medida ? substr($unidad->medida->medida_nombre, 0, 3) : 'UND',
                'precio' => optional($unidad)->precio ? number_format($unidad->precio, 2, '.', '') : '0.00'
            ];
        }
        
        // Paginación
        $itemsPorPagina = 90;
        $totalItems = count($productosOrdenados);
        $pagina = 1;
        
        for($i = 0; $i < $totalItems; $i += $itemsPorPagina) {
            $productosPagina = array_slice($productosOrdenados, $i, $itemsPorPagina);
            imprimirPagina($productosPagina, $local, $fecha, $pagina);
            $pagina++;
        }
    @endphp
</body>
</html>