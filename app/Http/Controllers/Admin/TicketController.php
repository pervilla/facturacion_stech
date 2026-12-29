<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\Item;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Str;
use Luecano\NumeroALetras\NumeroALetras;
use Mike42\Escpos\EscposImage;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class TicketController extends Controller
{
    private function autorizarComprobante(Comprobante $comprobante): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(401);
        }
        if ($user->hasRole('admin')) {
            return;
        }
        if (! $user->almacenes()->where('almacenes.alm_id', $comprobante->alm_id)->exists()) {
            abort(403, 'No tiene acceso al comprobante solicitado.');
        }
    }

    public function posdata(string $id)
    {
        $comprobanteBase = Comprobante::findOrFail($id);
        $this->autorizarComprobante($comprobanteBase);

        $empresa = Empresa::find($comprobanteBase->empresa_id) ?? Empresa::first();
        $comprobante = Comprobante::where('comprobantes.id', $id)
            ->leftJoin('entidades_comerciales', 'entidades_comerciales.id', '=', 'comprobantes.cliente_id')
            ->leftJoin('tipo_clientes', 'tipo_clientes.id', '=', 'entidades_comerciales.tipo_cliente_id')->firstOrFail();

        $items = Item::where('items.comprobante_id', $id)
            ->join('medida', 'medida.medida_id', '=', 'items.unidad_id')->get();

        $local = Almacene::find($comprobanteBase->alm_id)
            ?? Almacene::where('alm_id', session('almacen'))->first();

        $datos['local'] = [
            'direccion' => $local->alm_direccion ?? '',
            'telefono' => $local->alm_telefono ?? '',
        ];

        $datos['empresa'] = [
            'empresa' => $empresa->empresa,
            'ruc' => $empresa->ruc,
            'domicilio_fiscal' => $empresa->domicilio_fiscal,
            'telefono_movil' => $empresa->telefono_movil,
            'departamento' => $empresa->departamento,
            'provincia' => $empresa->provincia,
            'distrito' => $empresa->distrito,
        ];

        $datos['comprobante'] = [
            'tipo' => intval($comprobante->tipo_documento_id),
            'serie' => $comprobante->serie,
            'numero' => $comprobante->numero,
            'fecha_de_emision' => strtotime($comprobante->fecha_de_emision),
            'total_gravada' => $comprobante->total_gravada,
            'total_igv' => $comprobante->total_igv,
            'total_a_pagar' => $comprobante->total_a_pagar,
            'empleado_insert' => auth()->user()->name,
            'observaciones' => $comprobante->observaciones ? Str::upper($comprobante->observaciones) : '',
            'condicion_venta' => 'CONTADO',
            'hash' => $comprobante->des_sunat,
        ];

        $datos['cliente'] = [
            'ruc' => $comprobante->ruc,
            'razon_social' => $comprobante->razon_social,
            'domicilio1' => $comprobante->domicilio1,
            'tipo' => $comprobante->codigo,
        ];

        $dataDatos = [];
        foreach ($items as $Ditem) {
            $dataDatos[] = [
                'prod_id' => $Ditem->producto_id,
                'prod_ds' => $Ditem->descripcion,
                'prod_ct' => $Ditem->cantidad,
                'prod_im' => $Ditem->importe,
                'prod_to' => $Ditem->total,
            ];
        }

        $datos['detalle'] = $dataDatos;

        return response()->json(['success' => 'Comprobante encontrado.', 'datos' => $datos]);
    }

    public function pdf(string $id)
    {
        $comprobanteBase = Comprobante::findOrFail($id);
        $this->autorizarComprobante($comprobanteBase);

        $empresa = Empresa::find($comprobanteBase->empresa_id) ?? Empresa::first();
        $comprobante = Comprobante::where('comprobantes.id', $id)
            ->leftJoin('entidades_comerciales', 'entidades_comerciales.id', '=', 'comprobantes.cliente_id')
            ->leftJoin('tipo_clientes', 'tipo_clientes.id', '=', 'entidades_comerciales.tipo_cliente_id')
            ->leftJoin('monedas', 'monedas.id', '=', 'comprobantes.moneda_id')->firstOrFail();

        $detalle = Item::where('items.comprobante_id', $id)
            ->leftJoin('medida', 'medida.medida_id', '=', 'items.unidad_id')->get();

        $data['empresa'] = $empresa;
        $data['comprobante'] = $comprobante;
        $data['detalle'] = $detalle;

        if ($comprobante->alm_id) {
            $data['local'] = Almacene::where('alm_id', $comprobante->alm_id)->first();
        }

        if ($data['comprobante']->tipo_documento_id == 3) {
            $data['documento'] = 'BOLETA ELECTRONICA ';
            $data['tipoDoc'] = 'DNI : '.$data['comprobante']->ruc;
            $data['direccion'] = '';
        } elseif ($data['comprobante']->tipo_documento_id == 1) {
            $data['documento'] = 'FACTURA ELECTRONICA ';
            $data['tipoDoc'] = 'RUC : '.$data['comprobante']->ruc;
            $data['direccion'] = $data['comprobante']->direccion."\n";
        } elseif ($data['comprobante']->tipo_documento_id == 100) {
            $data['documento'] = 'GUIA ELECTRONICA';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        } elseif ($data['comprobante']->tipo_documento_id == 101) {
            $data['documento'] = 'GUIA SALIDA';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        } elseif (in_array($data['comprobante']->tipo_documento_id, [102, 103, 104])) {
            $data['documento'] = 'GUIA INGRESO';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        }

        $nombre = $data['documento'].$data['comprobante']->serie.'-'.$data['comprobante']->numero.'.pdf';

        $html = view('admin.comprobante.pdf', $data)->render();
        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('chroot', public_path());
        $dompdf = new Dompdf($options);

        $html = preg_replace('/\s+/', ' ', $html);
        $html = mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8');

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->setBasePath(public_path());
        $dompdf->render();
        $dompdf->stream($nombre, ['Attachment' => false]);
    }

    public function html(string $id)
    {
        $comprobanteBase = Comprobante::findOrFail($id);
        $this->autorizarComprobante($comprobanteBase);

        $empresa = Empresa::find($comprobanteBase->empresa_id) ?? Empresa::first();
        $comprobante = Comprobante::where('comprobantes.id', $id)
            ->leftJoin('entidades_comerciales', 'entidades_comerciales.id', '=', 'comprobantes.cliente_id')
            ->leftJoin('tipo_clientes', 'tipo_clientes.id', '=', 'entidades_comerciales.tipo_cliente_id')
            ->leftJoin('monedas', 'monedas.id', '=', 'comprobantes.moneda_id')->firstOrFail();

        $detalle = Item::where('items.comprobante_id', $id)
            ->leftJoin('medida', 'medida.medida_id', '=', 'items.unidad_id')->get();

        $data['empresa'] = $empresa;
        $data['comprobante'] = $comprobante;
        $data['detalle'] = $detalle;

        if ($comprobante->alm_id) {
            $data['local'] = Almacene::where('alm_id', $comprobante->alm_id)->first();
        }

        if ($data['comprobante']->tipo_documento_id == 3) {
            $data['documento'] = 'BOLETA ELECTRONICA ';
            $data['tipoDoc'] = 'DNI : '.$data['comprobante']->ruc;
            $data['direccion'] = '';
        } elseif ($data['comprobante']->tipo_documento_id == 1) {
            $data['documento'] = 'FACTURA ELECTRONICA ';
            $data['tipoDoc'] = 'RUC : '.$data['comprobante']->ruc;
            $data['direccion'] = $data['comprobante']->direccion."\n";
        } elseif ($data['comprobante']->tipo_documento_id == 100) {
            $data['documento'] = 'GUIA ELECTRONICA';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        } elseif ($data['comprobante']->tipo_documento_id == 101) {
            $data['documento'] = 'GUIA SALIDA';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        } elseif (in_array($data['comprobante']->tipo_documento_id, [102, 103, 104])) {
            $data['documento'] = 'GUIA INGRESO';
            $data['tipoDoc'] = '';
            $data['direccion'] = '';
        }

        // Convertir la fecha utilizando Carbon si es necesario o dejarla como string,
        // pero la vista espera timestamps o strings formateables.
        // En pdf() no se hace conversion explicita extra mas alla de lo que hace blade.

        return view('admin.comprobante.ticket', $data);
    }

    public function pos(array $data)
    {
        $log = User::where('id', $data['comprobante']->empleado_insert)->first();
        $connector = new WindowsPrintConnector('smb://asesor:159357@ventas2/6-EPSON TM-T20II Receipt');

        if ($data['comprobante']->tipo_documento_id == 3) {
            $documento = 'BOLETA : ';
            $tipoDoc = 'DNI : '.$data['comprobante']->ruc;
            $direccion = '';
        } elseif ($data['comprobante']->tipo_documento_id == 1) {
            $documento = 'FACTURA : ';
            $tipoDoc = 'RUC : '.$data['comprobante']->ruc;
            $direccion = 'DIRECCION : '.$data['comprobante']->domicilio1."\n";
        } elseif ($data['comprobante']->tipo_documento_id == 100) {
            $documento = 'GUIA : ';
            $tipoDoc = '';
            $direccion = '';
        }

        $cliente = $data['comprobante']->razon_social;
        $logo = EscposImage::load(public_path('imagen\logo.jpg'), false);
        $printer = new Printer($connector);

        $printer->setFont(Printer::FONT_B);
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->graphics($logo);
        $printer->feed();
        $printer->text($data['empresa']->empresa."\n");
        $printer->text('RUC: '.$data['empresa']->ruc."\n");
        $printer->text($data['empresa']->domicilio_fiscal."\n");
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text('----------------------------------------------------------------'."\n");
        $printer->text($documento);
        $printer->text(trim($data['comprobante']->serie).'-'.str_pad($data['comprobante']->numero, 6, '0', STR_PAD_LEFT)."\n");
        $printer->text('Fecha Emisión: ');
        $printer->text(date('d-m-Y', strtotime($data['comprobante']->fecha_de_emision))."\n");
        $printer->text('Responsable: ');
        $printer->text($log->name."\n");
        $printer->text('----------------------------------------------------------------'."\n");
        $printer->text('Cliente: ');
        $printer->text(trim($cliente)."\n");
        $printer->text($tipoDoc);
        $printer->text($direccion);
        $printer->text('----------------------------------------------------------------'."\n");
        $printer->text("PRODUCTO                         CANT.     P/U.         IMPORTE\n");
        $printer->text('----------------------------------------------------------------'."\n");

        foreach ($data['detalle'] as $val2) {
            $concepto = str_pad(substr(trim($val2->descripcion), 0, 64), 64, ' ');
            $monto = str_pad($val2->cantidad, 40, ' ', STR_PAD_LEFT);
            $monto .= ' ';
            $monto .= str_pad(substr($val2->medida_codigo_unidad, 0, 5), 5, ' ', STR_PAD_LEFT);
            $monto .= str_pad(number_format((float) round($val2->precio_base, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 8, ' ', STR_PAD_LEFT);
            $monto .= str_pad(number_format((float) round($val2->total, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 8, ' ', STR_PAD_LEFT);
            $printer->text($concepto."\n");
            $printer->text($monto."\n");
        }

        $printer->text('----------------------------------------------------------------'."\n");
        $printer->text(str_pad(substr('Subtotal :', 0, 15), 46, ' ', STR_PAD_LEFT));
        $printer->text(' S/. ');
        $printer->text(str_pad(number_format((float) round($data['comprobante']->total_gravada, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 12, ' ', STR_PAD_LEFT)."\n");

        $printer->text(str_pad(substr('DESCUENTO :', 0, 15), 46, ' ', STR_PAD_LEFT));
        $printer->text(' S/. ');
        $printer->text(str_pad(number_format((float) round(0.00, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 12, ' ', STR_PAD_LEFT)."\n");

        $printer->text(str_pad(substr('ISC :', 0, 15), 46, ' ', STR_PAD_LEFT));
        $printer->text(' S/. ');
        $printer->text(str_pad(number_format((float) round(0.00, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 12, ' ', STR_PAD_LEFT)."\n");

        $printer->text(str_pad(substr('IGV (18%) :', 0, 15), 46, ' ', STR_PAD_LEFT));
        $printer->text(' S/. ');
        $printer->text(str_pad(number_format((float) round($data['comprobante']->total_igv, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 12, ' ', STR_PAD_LEFT)."\n");

        $printer->text(str_pad(substr('IMPORTE TOTAL :', 0, 15), 46, ' ', STR_PAD_LEFT));
        $printer->text(' S/. ');
        $printer->setTextSize(2, 2);
        $printer->text(str_pad(number_format((float) round($data['comprobante']->total_a_pagar, 2, PHP_ROUND_HALF_DOWN), 2, '.', ','), 6, ' ', STR_PAD_LEFT)."\n");

        $printer->setTextSize(1, 1);

        $formatter = new NumeroALetras;
        $printer->setJustification(Printer::JUSTIFY_LEFT);
        $printer->text('SON: '.$formatter->toMoney($data['comprobante']->total_a_pagar, 2, 'SOLES', 'CENTIMOS')."\n");

        $printer->text("Forma de pago: CONTADO \n");
        $printer->qrCode('20450337839|01|'.$data['comprobante']->serie.'|'.$data['comprobante']->numero.'|0.00|'.$data['comprobante']->total_a_pagar.'|'.date('Y-m-d', strtotime($data['comprobante']->fecha_de_emision)).'|6|', Printer::QR_ECLEVEL_L, 5);

        $printer->text("\n");

        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text('Representación impresa de la '."\n");
        $printer->text('Obligado a ser Emisor Electrónico mediante la Resolución de Superintendecia'."\n");
        $printer->text("N° 155-2017/SUNAT-Anexo IV  \n");
        $printer->text(' '."\n");
        $printer->setJustification(Printer::JUSTIFY_CENTER);
        $printer->text("GRACIAS POR SU VISITA !  \n");

        $printer->feed(3);
        $printer->cut();
        $printer->pulse();
        $printer->close();
    }
}
