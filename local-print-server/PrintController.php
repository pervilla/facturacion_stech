<?php
require_once 'vendor/autoload.php';
$config = require 'config.php';

use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;
use Luecano\NumeroALetras\NumeroALetras;

class PrintController
{
    private function getConnection()
    {
        $config = require 'config.php';
        return $config['printer_connection'];
    }

    public function print($datos)
    {
        // Convertir a objeto para acceso uniforme
        if (is_string($datos)) {
            $data = json_decode($datos);
        } else if (is_array($datos)) {
            $data = json_decode(json_encode($datos));
        } else {
            $data = $datos;
        }
        
        $connector = new WindowsPrintConnector($this->getConnection());
        $printer = new Printer($connector);
        $printer->setFont(Printer::FONT_B);
        $this->printHeader($printer, $data);
        $this->printCompanyInfo($printer, $data);
        $this->printInvoiceInfo($printer, $data);
        $this->printClientInfo($printer, $data);
        $this->printItems($printer, $data);
        $this->printTotals($printer, $data);
        $this->printFooter($printer, $data);

        $printer->close();
    }

    /**
     * Imprimir reporte de cierre de caja
     */
    public function printCierreCaja($datos)
    {
        if (is_string($datos)) {
            $data = json_decode($datos);
        } else if (is_array($datos)) {
            $data = json_decode(json_encode($datos));
        } else {
            $data = $datos;
        }

        $connector = new WindowsPrintConnector($this->getConnection());
        $printer = new Printer($connector);

        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text("REPORTE DE CIERRE DE CAJA\n");
        $printer->feed();
        $printer->setTextSize(2, 2);
        $printer->text($data->local . "\n");
        $printer->setTextSize(1, 1);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text(str_repeat("-", 42) . "\n");
        $printer->text("FECHA: " . date('d-m-Y', strtotime($data->caja->CAJ_FECHA)) . "\n");
        $printer->text("CAJA: " . $data->nrocaja . "  DOCUMENTOS: " . $data->caja->CAJ_NUMFAC . "\n");
        $printer->text("CLIENTES: " . $data->caja->CAJ_NUMOPER . "\n");
        $printer->text(str_repeat("-", 42) . "\n");
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setTextSize(2, 2);
        $printer->text("S/. " . number_format($data->caja->CAJ_EFECTIVO, 2) . "\n");
        $printer->setTextSize(1, 1);
        $printer->feed();

        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("MOVIMIENTOS:\n");
        $printer->text(str_repeat("-", 42) . "\n");
        $tot_mov = 0;
        foreach ($data->movimientos as $val) {
            $descr = $val->name . ": " . $val->CMV_DESCRIPCION;
            $descr = str_pad(substr($descr, 0, 30), 30, " ");
            $monto = "S/. " . str_pad(number_format($val->CMV_MONTO, 2), 8, " ", STR_PAD_LEFT);
            $printer->text($descr . " " . $monto . "\n");
            $tot_mov += $val->CMV_MONTO;
        }

        $printer->text(str_repeat("-", 42) . "\n");
        $totalConMov = $tot_mov + $data->caja->CAJ_EFECTIVO;
        $printer->text(str_pad("TOTAL CAJA:", 30) . " S/. " . number_format($totalConMov, 2) . "\n");
        $printer->text(str_pad("TOTAL SISTEMA:", 30) . " S/. " . number_format($data->total, 2) . "\n");
        $diferencia = $totalConMov - $data->total;
        $printer->text(str_pad("DIFERENCIA:", 30) . " S/. " . number_format($diferencia, 2) . "\n");
        $printer->text(str_repeat("-", 42) . "\n");
        $printer->text("CAJERO: " . $data->usuario . "\n");
        $printer->text("FIRMA: __________________________\n");
        $printer->feed(2);
        $printer->cut();
        $printer->pulse();
        $printer->close();
    }

    private function printHeader($printer, $data)
    {
        // Logo desactivado temporalmente - funciona perfectamente sin él
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        
        // Opcional: agregar texto del nombre de la empresa como "logo"
        $printer->setTextSize(2, 1);
        $printer->text($data->empresa->empresa . "\n");
        $printer->setTextSize(1, 1);
        $printer->feed();
    }
    


    private function printCompanyInfo($printer, $data)
    {
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        // El nombre ya se imprime en printHeader, solo agregar el resto
        $printer->text("RUC: " . $data->empresa->ruc . "\n");
        $printer->text($data->empresa->domicilio_fiscal . "\n");
        
        if (isset($data->local->direccion)) {
            $printer->text("Tienda: " . $data->local->direccion . "\n");
            $printer->text("Teléfono: " . $data->local->telefono . "\n");
        }
    }

    private function printInvoiceInfo($printer, $data)
    {
        $tipoDoc = $data->comprobante->tipo == 3 ? "BOLETA" : 
                  ($data->comprobante->tipo == 1 ? "FACTURA" : "GUIA");
        
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text(str_repeat("-", 64) . "\n");
        $printer->text($tipoDoc . ": " . $data->comprobante->serie . "-" . str_pad($data->comprobante->numero, 8, "0", STR_PAD_LEFT) . "\n");
        $printer->text("Fecha: " . date('d-m-Y', $data->comprobante->fecha_de_emision) . "\n");
        $printer->text("Responsable: " . $data->comprobante->empleado_insert . "\n");
        if (!empty($data->comprobante->observaciones)) {
            $printer->text("Observaciones: " . $data->comprobante->observaciones . "\n");
        }
    }

    private function printClientInfo($printer, $data)
    {
        $printer->text(str_repeat("-", 64) . "\n");
        $printer->text("Cliente: " . $data->cliente->razon_social . "\n");
        
        if ($data->comprobante->tipo != 100) {
            $docType = $data->cliente->tipo == 6 ? 'RUC: ' : 'DNI: ';
            $printer->text($docType . $data->cliente->ruc . "\n");
            
            if ($data->comprobante->tipo == 1 && !empty($data->cliente->domicilio1)) {
                $printer->text("Dirección: " . $data->cliente->domicilio1 . "\n");
            }
        }
        $printer->text("Condición: " . ($data->comprobante->condicion_venta ?? 'CONTADO') . "\n");
    }

    private function printItems($printer, $data)
    {
        $printer->text(str_repeat("-", 64) . "\n");
        $printer->text("PRODUCTO                         CANT.     P/U.         IMPORTE\n");
        $printer->text(str_repeat("-", 64) . "\n");

        foreach ($data->detalle as $item) {
            // Línea del producto (descripción completa)
            $concepto = str_pad(substr(trim($item->prod_ds), 0, 64), 64, " ");
            
            // Línea de datos numéricos
            $monto = str_pad($item->prod_ct, 40, " ", STR_PAD_LEFT);
            $monto .= " ";
            $monto .= str_pad(substr("UND", 0, 5), 5, " ", STR_PAD_LEFT);
            $monto .= str_pad(number_format((float)round($item->prod_im, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 8, " ", STR_PAD_LEFT);
            $monto .= str_pad(number_format((float)round($item->prod_to, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 8, " ", STR_PAD_LEFT);
            
            $printer->text($concepto . "\n");
            $printer->text($monto . "\n");
        }
    }

    private function printTotals($printer, $data)
    {
        $printer->text(str_repeat("-", 64) . "\n");
        
        // Solo mostrar subtotal si hay IGV
        if ($data->comprobante->total_igv > 0) {
            $printer->text(str_pad("Subtotal: S/. " . number_format($data->comprobante->total_gravada, 2), 64, " ", STR_PAD_LEFT) . "\n");
            $printer->text(str_pad("IGV (18%): S/. " . number_format($data->comprobante->total_igv, 2), 64, " ", STR_PAD_LEFT) . "\n");
        }
        
        $printer->setTextSize(2, 2);
        $printer->text(str_pad("TOTAL: S/. " . number_format($data->comprobante->total_a_pagar, 2), 32, " ", STR_PAD_LEFT) . "\n");
        $printer->setTextSize(1, 1);

        $formatter = new NumeroALetras();
        $printer->text("SON: " . $formatter->toMoney($data->comprobante->total_a_pagar, 2, 'SOLES', 'CENTIMOS') . "\n");
    }

    private function printFooter($printer, $data)
    {
        if (in_array($data->comprobante->tipo, [1, 3])) {
            $qrData = implode("|", [
                $data->empresa->ruc,
                "0" . $data->comprobante->tipo,
                $data->comprobante->serie,
                $data->comprobante->numero,
                $data->comprobante->total_igv,
                $data->comprobante->total_a_pagar,
                date('Y-m-d', $data->comprobante->fecha_de_emision),
                $data->cliente->tipo,
                $data->cliente->ruc,
                $data->comprobante->hash ?? ''
            ]);
            
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->qrCode($qrData, Printer::QR_ECLEVEL_L, 5);
        }

        $printer->text("\nGRACIAS POR SU VISITA!\n");
        $printer->feed(3);
        $printer->cut();
        $printer->pulse();
    }
}
?>