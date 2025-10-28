<?php
// Controlador de prueba que simula impresión sin hardware
class TestPrintController
{
    public function print($datos)
    {
        $data = is_string($datos) ? json_decode($datos) : (object)$datos;
        
        // Validar datos básicos
        if (!isset($data->empresa) || !isset($data->comprobante)) {
            throw new Exception('Datos incompletos para impresión');
        }

        // Simular proceso de impresión
        $this->logPrintData($data);
        
        // Manejar tanto objetos como arrays para el retorno
        $empresa = is_object($data) ? ($data->empresa ?? null) : ($data['empresa'] ?? null);
        $comprobante = is_object($data) ? ($data->comprobante ?? null) : ($data['comprobante'] ?? null);
        $detalle = is_object($data) ? ($data->detalle ?? []) : ($data['detalle'] ?? []);
        
        $empresaNombre = is_object($empresa) ? ($empresa->empresa ?? 'N/A') : ($empresa['empresa'] ?? 'N/A');
        $serie = is_object($comprobante) ? ($comprobante->serie ?? '') : ($comprobante['serie'] ?? '');
        $numero = is_object($comprobante) ? ($comprobante->numero ?? '') : ($comprobante['numero'] ?? '');
        $total = is_object($comprobante) ? ($comprobante->total_a_pagar ?? 0) : ($comprobante['total_a_pagar'] ?? 0);
        
        return [
            'success' => true,
            'message' => 'Impresión simulada exitosa',
            'details' => [
                'empresa' => $empresaNombre,
                'documento' => $serie . '-' . $numero,
                'total' => $total,
                'items' => count($detalle)
            ]
        ];
    }

    private function logPrintData($data)
    {
        $logFile = 'print_test.log';
        $timestamp = date('Y-m-d H:i:s');
        $logEntry = "[$timestamp] Impresión simulada:\n";
        
        // Manejar tanto objetos como arrays
        $empresa = is_object($data) ? ($data->empresa ?? null) : ($data['empresa'] ?? null);
        $comprobante = is_object($data) ? ($data->comprobante ?? null) : ($data['comprobante'] ?? null);
        $detalle = is_object($data) ? ($data->detalle ?? []) : ($data['detalle'] ?? []);
        
        $empresaNombre = is_object($empresa) ? ($empresa->empresa ?? 'N/A') : ($empresa['empresa'] ?? 'N/A');
        $serie = is_object($comprobante) ? ($comprobante->serie ?? '') : ($comprobante['serie'] ?? '');
        $numero = is_object($comprobante) ? ($comprobante->numero ?? '') : ($comprobante['numero'] ?? '');
        $total = is_object($comprobante) ? ($comprobante->total_a_pagar ?? 0) : ($comprobante['total_a_pagar'] ?? 0);
        
        $logEntry .= "- Empresa: " . $empresaNombre . "\n";
        $logEntry .= "- Documento: " . $serie . '-' . $numero . "\n";
        $logEntry .= "- Total: S/. " . $total . "\n";
        $logEntry .= "- Items: " . count($detalle) . "\n";
        $logEntry .= str_repeat('-', 50) . "\n";
        
        file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
    }
}
?>