<?php
// Configurar manejo de errores para APIs
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$configFile = __DIR__ . '/config.php';
if (! is_file($configFile)) {
    http_response_code(500);
    echo json_encode(['error' => 'Falta config.php en el servidor de impresión']);
    exit;
}
$serverConfig = require $configFile;
$allowedOrigin = rtrim((string) ($serverConfig['allowed_origin'] ?? 'http://127.0.0.1:8000'), '/');
$requestOrigin = rtrim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''), '/');

if ($requestOrigin !== '' && $requestOrigin === $allowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $allowedOrigin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-CSRF-TOKEN, x-csrf-token');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $requestOrigin !== '' && $requestOrigin !== $allowedOrigin) {
    http_response_code(403);
    echo json_encode(['error' => 'Origen no autorizado']);
    exit;
}

// Manejo de errores fatales para APIs
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if (substr($uri, 0, 5) === '/api/' || $uri === '/status') {
            header('Content-Type: application/json');
            http_response_code(500);
            echo json_encode(['error' => 'Error interno del servidor: ' . $error['message']]);
        }
    }
});

try {
    require_once 'PrintController.php';
} catch (Exception $e) {
    // Si falla cargar PrintController, continuar sin él
}

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

// Solo establecer JSON para APIs
if (substr($uri, 0, 5) === '/api/' || $uri === '/status') {
    header('Content-Type: application/json');
}

// Servir solo archivos estáticos permitidos (nunca PHP, config, logs ni JSON)
if ($method === 'GET' && $uri !== '/status' && substr($uri, 0, 5) !== '/api/') {
    $file = ltrim($uri, '/');
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $allowed = ['html', 'css', 'js', 'png', 'jpg', 'jpeg', 'gif', 'svg', 'ico'];

    if ($file !== '' && ! str_contains($file, '..') && in_array($ext, $allowed, true) && is_file(__DIR__ . DIRECTORY_SEPARATOR . $file)) {
        $contentTypes = [
            'html' => 'text/html; charset=utf-8',
            'css' => 'text/css',
            'js' => 'application/javascript',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
        ];
        header('Content-Type: ' . ($contentTypes[$ext] ?? 'application/octet-stream'));
        readfile(__DIR__ . DIRECTORY_SEPARATOR . $file);
        exit;
    }
}

// Endpoint de estado
if ($uri === '/status' && $method === 'GET') {
    echo json_encode([
        'status' => 'online',
        'timestamp' => time(),
        'version' => '1.0.0'
    ]);
    exit;
}

// Endpoint de configuración
if ($uri === '/api/config' && $method === 'GET') {
    echo json_encode([
        'printer_configured' => ! empty($serverConfig['printer_connection'] ?? ''),
        'php_version' => phpversion(),
        'extensions' => [
            'gd' => extension_loaded('gd'),
            'mbstring' => extension_loaded('mbstring'),
            'escpos' => class_exists('Mike42\\Escpos\\Printer')
        ],
        'server_time' => date('Y-m-d H:i:s'),
        'test_mode_available' => file_exists('TestPrintController.php'),
        'log_file' => file_exists('print_test.log') ? 'Disponible' : 'No creado aún'
    ]);
    exit;
}

// Endpoint de test sin logo
if ($uri === '/api/test-no-logo' && $method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['datos'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    try {
        if (!class_exists('PrintController')) {
            throw new Exception('PrintController no disponible');
        }
        
        // Crear una versión temporal sin logo
        $printer = new PrintController();
        
        // Modificar temporalmente para saltar el logo
        $data = $input['datos'];
        if (is_array($data)) {
            $data = json_decode(json_encode($data));
        }
        
        $configPrint = require __DIR__ . '/config.php';
        $connector = new Mike42\Escpos\PrintConnectors\WindowsPrintConnector($configPrint['printer_connection']);
        $printerObj = new Mike42\Escpos\Printer($connector);
        $printerObj->setFont(Mike42\Escpos\Printer::FONT_B);
        
        // Solo texto, sin logo
        $printerObj->setJustification(Mike42\Escpos\Printer::JUSTIFY_CENTER);
        $printerObj->text("=== PRUEBA SIN LOGO ===\n");
        $printerObj->text($data->empresa->empresa . "\n");
        $printerObj->text("RUC: " . $data->empresa->ruc . "\n");
        $printerObj->text("BOLETA: " . $data->comprobante->serie . "-" . $data->comprobante->numero . "\n");
        $printerObj->text("TOTAL: S/. " . number_format($data->comprobante->total_a_pagar, 2) . "\n");
        $printerObj->feed(3);
        $printerObj->cut();
        $printerObj->close();
        
        echo json_encode(['success' => true, 'message' => 'Impresión sin logo exitosa']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => $e->getMessage(),
            'type' => get_class($e)
        ]);
    }
    exit;
}

// Endpoint de test simple
if ($uri === '/api/test' && $method === 'POST') {
    try {
        require_once 'TestPrintController.php';
        $testPrinter = new TestPrintController();
        
        // Datos de prueba mínimos
        $testData = [
            'empresa' => ['empresa' => 'Test Company'],
            'comprobante' => ['serie' => 'T001', 'numero' => '001', 'total_a_pagar' => 10.00],
            'detalle' => [['prod_ds' => 'Test Product']]
        ];
        
        $result = $testPrinter->print($testData);
        echo json_encode($result);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => $e->getMessage(),
            'type' => get_class($e)
        ]);
    }
    exit;
}

// Endpoint de impresión
if ($uri === '/api/print' && $method === 'POST') {
    $input = null;
    // El cliente envía como form-data (jQuery por defecto), no JSON
    if (isset($_POST['datos'])) {
        $input = ['datos' => $_POST['datos']];
    } else {
        $input = json_decode(file_get_contents('php://input'), true);
    }
    
    // Guardar datos recibidos para diagnóstico
    $debugFile = 'received_data.json';
    file_put_contents($debugFile, json_encode($input, JSON_PRETTY_PRINT));
    
    if (!$input || !isset($input['datos'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    try {
        if (!class_exists('PrintController')) {
            throw new Exception('PrintController no disponible - verificar dependencias');
        }
        $printer = new PrintController();
        $printer->print($input['datos']);
        echo json_encode(['success' => true, 'message' => 'Impresión exitosa']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => $e->getMessage(),
            'type' => get_class($e),
            'line' => $e->getLine()
        ]);
    }
    exit;
}

// Endpoint de impresión de cierre de caja (printer2)
if ($uri === '/api/print2' && $method === 'POST') {
    $input = null;
    if (isset($_POST['datos'])) {
        $input = ['datos' => $_POST['datos']];
    } else {
        $input = json_decode(file_get_contents('php://input'), true);
    }
    
    if (!$input || !isset($input['datos'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    try {
        if (!class_exists('PrintController')) {
            throw new Exception('PrintController no disponible - verificar dependencias');
        }
        $printer = new PrintController();
        $printer->printCierreCaja($input['datos']);
        echo json_encode(['success' => true, 'message' => 'Impresión de cierre exitosa']);
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode([
            'error' => $e->getMessage(),
            'type' => get_class($e),
            'line' => $e->getLine()
        ]);
    }
    exit;
}

// Endpoint de diagnóstico de imagen
if ($uri === '/api/image-test' && $method === 'GET') {
    $logoPath = 'images/logo.png';
    $result = [
        'file_exists' => file_exists($logoPath),
        'file_size' => file_exists($logoPath) ? filesize($logoPath) : 0,
        'file_readable' => file_exists($logoPath) ? is_readable($logoPath) : false,
        'gd_enabled' => extension_loaded('gd'),
        'image_info' => null
    ];
    
    if (file_exists($logoPath)) {
        try {
            $imageInfo = getimagesize($logoPath);
            $result['image_info'] = $imageInfo;
            
            // Intentar cargar con EscposImage
            require_once 'vendor/autoload.php';
            $logo = Mike42\Escpos\EscposImage::load($logoPath, false);
            $result['escpos_load'] = 'success';
        } catch (Exception $e) {
            $result['escpos_load'] = 'error: ' . $e->getMessage();
        }
    }
    
    echo json_encode($result);
    exit;
}

// Endpoint para ver datos recibidos
if ($uri === '/api/received-data' && $method === 'GET') {
    $dataFile = 'received_data.json';
    if (file_exists($dataFile)) {
        $data = file_get_contents($dataFile);
        echo json_encode([
            'success' => true,
            'data' => json_decode($data, true),
            'raw' => $data
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No hay datos capturados aún'
        ]);
    }
    exit;
}

// Endpoint para ver errores del logo
if ($uri === '/api/logo-errors' && $method === 'GET') {
    $logFile = 'logo_errors.log';
    if (file_exists($logFile)) {
        $logs = file_get_contents($logFile);
        echo json_encode([
            'success' => true,
            'logs' => $logs,
            'size' => filesize($logFile)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No hay errores de logo registrados'
        ]);
    }
    exit;
}

// Endpoint para ver logs de prueba
if ($uri === '/api/logs' && $method === 'GET') {
    $logFile = 'print_test.log';
    if (file_exists($logFile)) {
        $logs = file_get_contents($logFile);
        echo json_encode([
            'success' => true,
            'logs' => $logs,
            'size' => filesize($logFile)
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'No hay logs disponibles'
        ]);
    }
    exit;
}

// Ruta no encontrada
http_response_code(404);
echo json_encode(['error' => 'Endpoint no encontrado']);
?>