<?php

require_once 'vendor/autoload.php';
$config = require 'config.php';

use Luecano\NumeroALetras\NumeroALetras;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class PrintController
{
    private function getConnection()
    {
        $config = require 'config.php';

        return $config['printer_connection'];
    }

    private function cols()
    {
        $config = require 'config.php';

        return $config['printer_columns'] ?? 42;
    }

    private function linea()
    {
        return str_repeat('-', $this->cols())."\n";
    }

    private function numWidth()
    {
        // Espacio fijo para: CANT(5) + P/U(7) + IMPORTE(8) = 20
        return 5 + 7 + 8;
    }

    private function descWidth()
    {
        return $this->cols() - $this->numWidth();
    }

    public function print($datos)
    {
        if (is_string($datos)) {
            $data = json_decode($datos);
        } elseif (is_array($datos)) {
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

    private function printHeader($printer, $data)
    {
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setTextSize(2, 1);
        $printer->text($data->empresa->empresa."\n");
        $printer->setTextSize(1, 1);
        $printer->feed();
    }

    private function printCompanyInfo($printer, $data)
    {
        $c = $this->cols();
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text('RUC: '.$data->empresa->ruc."\n");
        $printer->text($data->empresa->domicilio_fiscal."\n");

        if (isset($data->local->direccion)) {
            $printer->text('Tienda: '.$data->local->direccion."\n");
            $printer->text('Teléfono: '.$data->local->telefono."\n");
        }
    }

    private function printInvoiceInfo($printer, $data)
    {
        $c = $this->cols();
        $tipoDoc = $data->comprobante->tipo == 3 ? 'BOLETA' :
                  ($data->comprobante->tipo == 1 ? 'FACTURA' : 'GUIA');

        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text(str_repeat('-', $c)."\n");
        $printer->text($tipoDoc.': '.$data->comprobante->serie.'-'.str_pad($data->comprobante->numero, 8, '0', STR_PAD_LEFT)."\n");
        $printer->text('Fecha: '.date('d-m-Y', $data->comprobante->fecha_de_emision)."\n");
        $printer->text('Responsable: '.$data->comprobante->empleado_insert."\n");
        if (! empty($data->comprobante->observaciones)) {
            $printer->text('Observaciones: '.$data->comprobante->observaciones."\n");
        }
    }

    private function printClientInfo($printer, $data)
    {
        $c = $this->cols();
        $printer->text(str_repeat('-', $c)."\n");
        $printer->text('Cliente: '.$data->cliente->razon_social."\n");

        if ($data->comprobante->tipo != 100) {
            $docType = $data->cliente->tipo == 6 ? 'RUC: ' : 'DNI: ';
            $printer->text($docType.$data->cliente->ruc."\n");
            if ($data->comprobante->tipo == 1 && ! empty($data->cliente->domicilio1)) {
                $printer->text('Dirección: '.$data->cliente->domicilio1."\n");
            }
        }
        $printer->text('Condición: '.($data->comprobante->condicion_venta ?? 'CONTADO')."\n");
    }

    private function printItems($printer, $data)
    {
        $c = $this->cols();
        $nw = $this->numWidth();
        $dw = $c;

        $printer->text($this->linea());
        $numsHeader = 'CANT. P/U. IMPORTE';
        $printer->text(str_pad('PRODUCTO', $c - strlen($numsHeader), ' ').$numsHeader."\n");
        $printer->text($this->linea());

        foreach ($data->detalle as $item) {
            $desc = trim($item->prod_ds);
            // Linea 1: descripcion completa
            $printer->text(substr($desc, 0, $c)."\n");
            // Linea 2: cant, precio unit, total (derecha)
            $cant = str_pad($item->prod_ct, 5, ' ', STR_PAD_LEFT);
            $pu = str_pad(number_format((float) round($item->prod_im, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 7, ' ', STR_PAD_LEFT);
            $tot = str_pad(number_format((float) round($item->prod_to, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 8, ' ', STR_PAD_LEFT);
            $printer->text(str_pad('', $c - $nw, ' ').$cant.$pu.$tot."\n");
        }
    }

    private function printTotals($printer, $data)
    {
        $c = $this->cols();
        $printer->text($this->linea());

        if ($data->comprobante->total_igv > 0) {
            $printer->text(str_pad('Subtotal: S/. '.number_format($data->comprobante->total_gravada, 2), $c, ' ', STR_PAD_LEFT)."\n");
            $printer->text(str_pad('IGV (18%): S/. '.number_format($data->comprobante->total_igv, 2), $c, ' ', STR_PAD_LEFT)."\n");
        }

        $printer->setTextSize(2, 2);
        $printer->setJustification(Printer::JUSTIFY_RIGHT);
        $printer->text('TOTAL: S/. '.number_format($data->comprobante->total_a_pagar, 2)."\n");
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->setTextSize(1, 1);

        $formatter = new NumeroALetras;
        $printer->text('SON: '.$formatter->toMoney($data->comprobante->total_a_pagar, 2, 'SOLES', 'CENTIMOS')."\n");
    }

    private function getSeasonalMessage()
    {
        $dia = (int) date('d');
        $mes = (int) date('m');
        $semanaDelAnio = (int) date('W');
        $ultimaSemana = (int) date('W', mktime(0, 0, 0, 12, 28));
        $primeraSemana = 1;

        // Amazonía: siempre si total_igv == 0 (se controla desde printFooter)

        // Enero - Año Nuevo
        if ($mes == 1 && $semanaDelAnio == $primeraSemana) {
            return "¡FELIZ AÑO NUEVO!\n";
        }
        // Febrero - San Valentín (14)
        if ($mes == 2 && $dia == 14) {
            return "¡FELIZ DÍA DEL AMOR Y LA AMISTAD!\n";
        }
        // Marzo/Abril - Semana Santa (aproximación: semana 14-16)
        if (($mes == 3 && $dia >= 20) || ($mes == 4 && $dia <= 10)) {
            if (in_array($semanaDelAnio, [14, 15, 16])) {
                return "FELIZ SEMANA SANTA\n";
            }
        }
        // Mayo - Día de la Madre (2° domingo de mayo)
        if ($mes == 5) {
            $segundoDomingo = 8 + (7 - (int) date('w', mktime(0, 0, 0, 5, 1))) % 7;
            if ($dia > 7 && $dia <= 14 && $dia == $segundoDomingo) {
                return "¡FELIZ DÍA DE LA MADRE!\n";
            }
            if ($dia == $segundoDomingo - 1 || $dia == $segundoDomingo + 1 || $dia == $segundoDomingo) {
                return "FELIZ DÍA DE LA MADRE\n";
            }
        }
        // Junio - Día del Padre (3° domingo)
        if ($mes == 6) {
            $primerDia = (int) date('w', mktime(0, 0, 0, 6, 1));
            $tercerDomingo = 15 + (7 - $primerDia) % 7;
            if ($dia == $tercerDomingo - 1 || $dia == $tercerDomingo || $dia == $tercerDomingo + 1) {
                return "FELIZ DÍA DEL PADRE\n";
            }
        }
        // Julio - Fiestas Patrias (28-29) / última semana = alusión
        if ($mes == 7 && ($dia >= 25 && $dia <= 31)) {
            return "¡FELICES FIESTAS PATRIAS!\n";
        }
        // Julio (última semana)
        if ($mes == 7 && $semanaDelAnio >= $ultimaSemana - 1) {
            return "FELICES FIESTAS PATRIAS - ¡VIVA EL PERÚ!\n";
        }
        // Octubre - Día de la Canción Criolla (31)
        if ($mes == 10 && $dia == 31) {
            return "FELIZ DÍA DE LA CANCIÓN CRIOLLA\n";
        }
        // Noviembre - Día de Todos los Santos (1)
        if ($mes == 11 && ($dia == 1 || $dia == 2)) {
            return "DÍA DE TODOS LOS SANTOS\n";
        }
        // Diciembre - Navidad (última semana)
        if ($mes == 12 && $semanaDelAnio >= $ultimaSemana - 1) {
            return "¡FELIZ NAVIDAD Y PRÓSPERO AÑO NUEVO!\n";
        }

        return '';
    }

    private function printFooter($printer, $data)
    {
        $c = $this->cols();

        if (in_array($data->comprobante->tipo, [1, 3])) {
            $qrData = implode('|', [
                $data->empresa->ruc,
                '0'.$data->comprobante->tipo,
                $data->comprobante->serie,
                $data->comprobante->numero,
                $data->comprobante->total_igv,
                $data->comprobante->total_a_pagar,
                date('Y-m-d', $data->comprobante->fecha_de_emision),
                $data->cliente->tipo,
                $data->cliente->ruc,
                $data->comprobante->hash ?? '',
            ]);
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->qrCode($qrData, Printer::QR_ECLEVEL_L, 5);
        }

        // Mensaje de exoneración IGV (Amazonía)
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        if ((float) $data->comprobante->total_igv == 0) {
            $printer->feed();
            $printer->setTextSize(1, 1);
            $printer->text("BIENES TRANSFERIDOS / SERVICIOS PRESTADOS\n");
            $printer->text("EN LA AMAZONÍA PARA SER CONSUMIDOS\n");
            $printer->text("EN LA MISMA - EXONERADOS DEL IGV\n");
        }

        // Mensaje de temporada / fecha festiva
        $mensaje = $this->getSeasonalMessage();
        if (! empty($mensaje)) {
            $printer->feed();
            $printer->setJustification(Printer::JUSTIFY_CENTER);
            $printer->setTextSize(2, 1);
            $printer->text($mensaje);
            $printer->setTextSize(1, 1);
        }

        $printer->feed();
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text("GRACIAS POR SU VISITA!\n");
        $printer->feed(3);
        $printer->cut();
        $printer->pulse();
    }

    /**
     * Imprimir reporte de cierre de caja
     */
    public function printCierreCaja($datos)
    {
        if (is_string($datos)) {
            $data = json_decode($datos);
        } elseif (is_array($datos)) {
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
        $printer->text($data->local."\n");
        $printer->setTextSize(1, 1);
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text($this->linea());
        $printer->text('FECHA: '.date('d-m-Y', strtotime($data->caja->CAJ_FECHA))."\n");
        $printer->text('CAJA: '.$data->nrocaja.'  DOCUMENTOS: '.$data->caja->CAJ_NUMFAC."\n");
        $printer->text('CLIENTES: '.$data->caja->CAJ_NUMOPER."\n");
        $printer->text($this->linea());
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->setTextSize(2, 2);
        $printer->text('S/. '.number_format($data->caja->CAJ_EFECTIVO, 2)."\n");
        $printer->setTextSize(1, 1);
        $printer->feed();

        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text("MOVIMIENTOS:\n");
        $printer->text($this->linea());
        $tot_mov = 0;
        foreach ($data->movimientos as $val) {
            $descr = $val->name.': '.$val->CMV_DESCRIPCION;
            $descr = str_pad(substr($descr, 0, $this->cols() - 10), $this->cols() - 10, ' ');
            $monto = 'S/. '.str_pad(number_format($val->CMV_MONTO, 2), 8, ' ', STR_PAD_LEFT);
            $printer->text($descr.' '.$monto."\n");
            $tot_mov += $val->CMV_MONTO;
        }

        $printer->text($this->linea());
        $totalConMov = $tot_mov + $data->caja->CAJ_EFECTIVO;
        $printer->text(str_pad('TOTAL CAJA:', $this->cols() - 10).' S/. '.number_format($totalConMov, 2)."\n");
        $printer->text(str_pad('TOTAL SISTEMA:', $this->cols() - 10).' S/. '.number_format($data->total, 2)."\n");
        $diferencia = $totalConMov - $data->total;
        $printer->text(str_pad('DIFERENCIA:', $this->cols() - 10).' S/. '.number_format($diferencia, 2)."\n");
        $printer->text($this->linea());
        $printer->text('CAJERO: '.$data->usuario."\n");
        $printer->text("FIRMA: __________________________\n");
        $printer->feed(2);
        $printer->cut();
        $printer->pulse();
        $printer->close();
    }
}
