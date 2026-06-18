<?php

namespace App\Services;

use App\Models\Almacene;
use App\Models\Comprobante;
use App\Models\Empresa;
use App\Models\EntidadComercial;
use App\Models\Item;
use App\Models\Producto;
use App\Models\ProductoAlmacen;
use App\Models\SerNum;
use App\Models\TipoIgv;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class VoiceAssistantService
{
    const STATE_IDLE = 'idle';
    const STATE_AWAITING_RUC = 'awaiting_ruc';
    const STATE_CONFIRMING_CLIENT = 'confirming_client';
    const STATE_AWAITING_ITEMS = 'awaiting_items';
    const STATE_AWAITING_PRODUCT_SELECTION = 'awaiting_product_selection';
    const STATE_CONFIRMING_INVOICE = 'confirming_invoice';
    const STATE_AWAITING_EMAIL = 'awaiting_email';
    const STATE_DONE = 'done';

    private $cacheTtl = 7200;

    public function getOrCreateConversation($conversationId, $almacenId = null)
    {
        $key = "voice_assistant:{$conversationId}";
        $data = Cache::get($key);

        if (!$data) {
            $data = [
                'state' => self::STATE_IDLE,
                'almacen_id' => $almacenId,
                'data' => [
                    'tipo_documento_id' => 1,
                    'ruc' => null,
                    'partial_ruc' => '',
                    'almacen_id' => $almacenId,
                    'client' => null,
                    'items' => [],
                    'product_options' => [],
                    'pending_item' => null,
                    'concept' => null,
                    'amount' => null,
                    'email' => null,
                    'comprobante' => null,
                ],
                'created_at' => now()->toIso8601String(),
                'updated_at' => now()->toIso8601String(),
            ];
            Cache::put($key, $data, $this->cacheTtl);
        } elseif ($almacenId && !$data['almacen_id']) {
            $data['almacen_id'] = $almacenId;
            Cache::put($key, $data, $this->cacheTtl);
        }

        return $data;
    }

    public function processMessage($conversationId, $message, $almacenId = null)
    {
        $conversation = $this->getOrCreateConversation($conversationId, $almacenId);
        $state = $conversation['state'];
        $message = trim($message);

        if (empty($message)) {
            return $this->buildResponse($conversation, 'No escuché nada. ¿Puedes repetirlo, por favor?');
        }

        if ($this->isCancelIntent($message) && $state !== self::STATE_IDLE) {
            return $this->resetToIdle($conversationId, $conversation, 'Operación cancelada. Cuando quieras, dime "generar factura" para empezar.');
        }

        switch ($state) {
            case self::STATE_IDLE:
                return $this->handleIdle($conversationId, $conversation, $message);
            case self::STATE_AWAITING_RUC:
                return $this->handleAwaitingRuc($conversationId, $conversation, $message);
            case self::STATE_CONFIRMING_CLIENT:
                return $this->handleConfirmingClient($conversationId, $conversation, $message);
            case self::STATE_AWAITING_ITEMS:
                return $this->handleAwaitingItems($conversationId, $conversation, $message);
            case self::STATE_AWAITING_PRODUCT_SELECTION:
                return $this->handleProductSelection($conversationId, $conversation, $message);
            case self::STATE_CONFIRMING_INVOICE:
                return $this->handleConfirmingInvoice($conversationId, $conversation, $message);
            case self::STATE_AWAITING_EMAIL:
                return $this->handleAwaitingEmail($conversationId, $conversation, $message);
            case self::STATE_DONE:
                return $this->handleDone($conversationId, $conversation, $message);
            default:
                return $this->buildResponse($conversation, 'No entendí. ¿Puedes repetirlo?');
        }
    }

    private function handleIdle($conversationId, $conversation, $message)
    {
        $lower = strtolower(trim($message));

        $tipoDoc = 1;
        if (strpos($lower, 'boleta') !== false) {
            $tipoDoc = 3;
        }

        if ($this->isCreateInvoiceIntent($message)) {
            $data = $conversation['data'];
            $data['almacen_id'] = $conversation['almacen_id'];
            $data['tipo_documento_id'] = $tipoDoc;
            $tipoLabel = $tipoDoc === 3 ? 'boleta' : 'factura';
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_RUC, $data,
                "Claro, dime el número de " . ($tipoDoc === 3 ? 'DNI' : 'RUC') . " del cliente, por favor.");
        }

        return $this->buildResponse($conversation,
            'Hola, soy tu asistente de facturación. Puedes decirme "generar factura" o "hacer boleta" para empezar.');
    }

    private function handleAwaitingRuc($conversationId, $conversation, $message)
    {
        $data = $conversation['data'];
        $isBoleta = ($data['tipo_documento_id'] ?? 1) === 3;
        $targetLen = $isBoleta ? 8 : 11;
        $label = $isBoleta ? 'DNI' : 'RUC';

        $currentPartial = $data['partial_ruc'] ?? '';
        $ruc = $this->extractRuc($message, $currentPartial, $targetLen);

        if ($ruc === null || $ruc === '') {
            return $this->buildResponse($conversation,
                "No entendí el {$label}. Dime los números, por ejemplo: 2 0 4 5 0 3 3 7 8 3 9");
        }

        if (strlen($ruc) < $targetLen) {
            $data['partial_ruc'] = $ruc;
            $remaining = $targetLen - strlen($ruc);
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_RUC, $data,
                "Llevo {$ruc}, me faltan {$remaining} dígitos. Continúa con los siguientes.");
        }

        $data['ruc'] = substr($ruc, 0, $targetLen);
        $data['partial_ruc'] = '';

        if (!$isBoleta) {
            $client = $this->findOrLookupClient($data['ruc']);
            if (!$client) {
                return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_RUC, $data,
                    "No encontré un cliente con el RUC {$data['ruc']}. ¿Puedes verificar el número e intentar de nuevo?");
            }
            $data['client'] = $client;
            return $this->transitionTo($conversationId, $conversation, self::STATE_CONFIRMING_CLIENT, $data,
                "Buscando en SUNAT... Encontrado: {$client['razon_social']}. ¿Es correcto?");
        }

        $client = EntidadComercial::where('ruc', $data['ruc'])->first();
        if ($client) {
            $data['client'] = [
                'id' => $client->id,
                'ruc' => $client->ruc,
                'razon_social' => $client->razon_social,
                'direccion' => $client->direccion,
                'email' => $client->email,
                'telefono' => $client->telefono,
            ];
        } else {
            $client = EntidadComercial::create([
                'ruc' => $data['ruc'],
                'razon_social' => 'CLIENTE CON DNI ' . $data['ruc'],
                'direccion' => '',
                'es_cliente' => true,
                'estado' => true,
                'eliminado' => false,
            ]);
            $data['client'] = [
                'id' => $client->id,
                'ruc' => $client->ruc,
                'razon_social' => $client->razon_social,
                'direccion' => $client->direccion,
                'email' => $client->email,
                'telefono' => $client->telefono,
            ];
        }

        return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
            "Entendido. ¿Qué productos o servicios deseas incluir? Por ejemplo: \"cheesecake de fresa 45 soles\".");
    }

    private function handleConfirmingClient($conversationId, $conversation, $message)
    {
        if ($this->isAffirmative($message)) {
            $data = $conversation['data'];
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
                'Entendido. ¿Qué productos o servicios deseas incluir? Por ejemplo: "cheesecake de fresa 45 soles".');
        }

        if ($this->isNegative($message)) {
            $data = $conversation['data'];
            $data['client'] = null;
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_RUC, $data,
                'Entendido. ¿Me puedes proporcionar el RUC correcto?');
        }

        return $this->buildResponse($conversation,
            'Por favor, confirma si el cliente es correcto. Di "sí" o "no".');
    }

    private function handleAwaitingItems($conversationId, $conversation, $message)
    {
        $data = $conversation['data'];
        $lower = strtolower(trim($message));

        if ($this->isAskingProducts($message)) {
            return $this->buildResponse($conversation,
                'Puedes decirme cualquier producto con su precio. Por ejemplo: "cheesecake de fresa 45 soles" o "gaseosa 5 soles".');
        }

        $isDoneAdding = preg_match('/\b(no\s*(?:mas|es todo|eso es todo|gracias)?|ya|terminamos?|listo|finalizar)\b/i', $lower)
            && !$this->extractConceptAndAmount($message);

        if ($isDoneAdding) {
            if (empty($data['items'])) {
                return $this->buildResponse($conversation,
                    'No has agregado ningún item. Dime el producto y monto, por ejemplo: "cheesecake 45 soles".');
            }
            return $this->showInvoiceSummary($conversationId, $conversation, $data);
        }

        if ($this->isAffirmative($message) && !$this->extractConceptAndAmount($message)) {
            return $this->buildResponse($conversation,
                'Dime el producto y su precio. Por ejemplo: "gaseosa 5 soles" o "cheesecake de fresa 45 soles".');
        }

        $extracted = $this->extractConceptAndAmount($message);

        if (!$extracted || !$extracted['amount'] || $extracted['amount'] <= 0) {
            return $this->buildResponse($conversation,
                'No pude identificar el producto y monto. Dímelo así: "cheesecake de fresa 45 soles". Si ya terminaste, di "no, eso es todo".');
        }

        $concept = strtoupper($extracted['concept'] ?: 'PRODUCTO');
        $amount = $extracted['amount'];

        if ($this->isCorrectionOfLastItem($message, $data['items'])) {
            $lastIdx = count($data['items']) - 1;
            if ($lastIdx >= 0) {
                $data['items'][$lastIdx]['amount'] = $amount;
                if ($concept !== 'PRODUCTO' && $concept !== $data['items'][$lastIdx]['concept']) {
                    $data['items'][$lastIdx]['concept'] = $concept;
                }
                $data['concept'] = $data['items'][$lastIdx]['concept'];
                $data['amount'] = $amount;
                $total = array_sum(array_column($data['items'], 'amount'));
                $totalFormatted = 'S/ ' . number_format($total, 2, '.', ',');
                return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
                    "Corregido. {$data['items'][$lastIdx]['concept']} ahora es S/ " . number_format($amount, 2, '.', ',') . ". Total {$totalFormatted}. ¿Otro producto o \"no\" para finalizar?");
            }
        }

        $products = $this->searchProducts($concept, $amount, $data['almacen_id']);

        if (count($products) === 1) {
            $p = $products[0];
            $label = $p['nombre'] . ($p['presentacion'] ? " ({$p['presentacion']})" : '');
            $concept = strtoupper($label);
            $amount = $p['price'];
        } elseif (count($products) > 1) {
            $data['product_options'] = $products;
            $data['pending_item'] = ['concept' => $concept, 'amount' => $amount];
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_PRODUCT_SELECTION, $data,
                $this->formatProductOptions($products, $concept, $amount));
        }

        $data['items'][] = ['concept' => $concept, 'amount' => $amount];
        $data['concept'] = $concept;
        $data['amount'] = $amount;
        $data['product_options'] = [];
        $data['pending_item'] = null;

        $total = array_sum(array_column($data['items'], 'amount'));
        $itemCount = count($data['items']);
        $totalFormatted = 'S/ ' . number_format($total, 2, '.', ',');

        return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
            "Agregado: {$concept} por S/ " . number_format($amount, 2, '.', ',') . ". Llevas {$itemCount} item(s), total {$totalFormatted}. ¿Deseas agregar otro producto o decirme \"no\" para finalizar?");
    }

    private function handleProductSelection($conversationId, $conversation, $message)
    {
        $data = $conversation['data'];
        $options = $data['product_options'] ?? [];
        $pending = $data['pending_item'] ?? null;

        if (empty($options)) {
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
                'No hay opciones pendientes. Dime el producto y su precio.');
        }

        $lower = strtolower(trim($message));

        $num = (int) $lower;
        if ($num >= 1 && $num <= count($options)) {
            $selected = $options[$num - 1];
            $concept = strtoupper($selected['nombre'] . ($selected['presentacion'] ? " ({$selected['presentacion']})" : ''));
            $amount = $selected['price'];

            $data['items'][] = ['concept' => $concept, 'amount' => $amount];
            $data['concept'] = $concept;
            $data['amount'] = $amount;
            $data['product_options'] = [];
            $data['pending_item'] = null;

            $total = array_sum(array_column($data['items'], 'amount'));
            $itemCount = count($data['items']);
            $totalFormatted = 'S/ ' . number_format($total, 2, '.', ',');

            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
                "Seleccionado: {$concept} por S/ " . number_format($amount, 2, '.', ',') . ". Llevas {$itemCount} item(s), total {$totalFormatted}. ¿Otro producto o \"no\" para finalizar?");
        }

        $extracted = $this->extractConceptAndAmount($message);
        if ($extracted && $extracted['amount'] && $extracted['amount'] > 0) {
            $data['product_options'] = [];
            $data['pending_item'] = null;
            $data['concept'] = strtoupper($extracted['concept'] ?: ($pending['concept'] ?? 'PRODUCTO'));
            $data['amount'] = $extracted['amount'];
            return $this->handleAwaitingItems($conversationId, $conversation, $message);
        }

        if ($this->isCancelIntent($message) || $this->isNegative($message)) {
            $data['product_options'] = [];
            $data['pending_item'] = null;
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_ITEMS, $data,
                'Ok. Dime otro producto o "no" para finalizar.');
        }

        return $this->buildResponse($conversation,
            'Di el número de la opción que deseas (1, 2, 3...), o dime otro producto.');
    }

    private function searchProducts($searchText, $price, $almacenId)
    {
        $searchText = strtoupper(trim($searchText));
        $searchText = str_replace(
            ['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ'],
            ['A', 'E', 'I', 'O', 'U', 'U', 'N'],
            $searchText
        );
        $searchText = preg_replace('/[^A-Z0-9\s]/', ' ', $searchText);
        $searchText = preg_replace('/\s+/', ' ', $searchText);
        $searchText = trim($searchText);

        if (empty($searchText) || strlen($searchText) < 2) return [];

        $words = array_filter(explode(' ', $searchText), function ($w) {
            return strlen($w) > 2;
        });

        if (empty($words)) return [];

        $query = Producto::active()
            ->where('prod_es_insumo', 0)
            ->whereHas('unidades')
            ->with(['unidades.medida']);

        if ($almacenId) {
            $query->whereHas('productoAlmacen', function ($q) use ($almacenId) {
                $q->where('alm_id', $almacenId);
            });
        }

        $query->where(function ($q) use ($words) {
            foreach ($words as $word) {
                $q->where('prod_nombre', 'like', "%{$word}%");
            }
        });

        $products = $query->orderBy('prod_nombre')->limit(15)->get();

        $results = [];
        foreach ($products as $prod) {
            foreach ($prod->unidades as $unidad) {
                $unitPrice = (float) ($unidad->precio ?? 0);
                $presentacion = $unidad->medida ? strtoupper($unidad->medida->medida ?? 'UNID') : 'UNID';

                $score = 0;
                $nameUpper = strtoupper($prod->prod_nombre);

                foreach ($words as $word) {
                    if (strpos($nameUpper, $word) !== false) {
                        $score += 10;
                    }
                }

                if ($nameUpper === $searchText) $score += 50;
                elseif (strpos($nameUpper, $searchText) === 0) $score += 30;
                elseif (strpos($nameUpper, $searchText) !== false) $score += 20;

                if ($price > 0 && abs($unitPrice - $price) < 0.01) {
                    $score += 40;
                } elseif ($price > 0) {
                    $ratio = min($unitPrice, $price) / max($unitPrice, $price);
                    if ($ratio > 0.8) $score += 15;
                }

                $results[] = [
                    'prod_id' => $prod->prod_id,
                    'codigo' => $prod->prod_codigo,
                    'nombre' => $prod->prod_nombre,
                    'presentacion' => $presentacion,
                    'price' => $unitPrice,
                    'score' => $score,
                ];
            }
        }

        usort($results, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        return array_slice($results, 0, 5);
    }

    private function formatProductOptions($products, $originalConcept, $originalAmount)
    {
        $lines = ["Encontré varias opciones para \"{$originalConcept}\":"];
        foreach ($products as $i => $p) {
            $presentacion = $p['presentacion'] ? " ({$p['presentacion']})" : '';
            $lines[] = ($i + 1) . ". {$p['nombre']}{$presentacion} - S/ " . number_format($p['price'], 2, '.', ',');
        }
        $lines[] = "Di el número de la opción que deseas.";
        return implode("\n", $lines);
    }

    private function handleConfirmingInvoice($conversationId, $conversation, $message)
    {
        if ($this->isAffirmative($message)) {
            $data = $conversation['data'];
            $clientEmail = $data['client']['email'] ?? null;

            if ($clientEmail) {
                return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_EMAIL, $data,
                    "Perfecto. ¿A qué correo electrónico envío el comprobante? El correo registrado es {$clientEmail}. Di el correo o 'al registrado'.");
            }

            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_EMAIL, $data,
                'Perfecto. ¿A qué correo electrónico envío el comprobante?');
        }

        $data = $conversation['data'];

        if ($this->isNegative($message)) {
            $cleanForParse = preg_replace('/\bno\b/i', '', $message);
            $cleanForParse = trim($cleanForParse);
            if (!empty($cleanForParse)) {
                $correction = $this->extractConceptAndAmount($cleanForParse);
                if ($correction && $correction['amount'] && $correction['amount'] > 0) {
                    $data['items'][] = [
                        'concept' => strtoupper($correction['concept'] ?: 'PRODUCTO'),
                        'amount' => $correction['amount'],
                    ];
                    $data['concept'] = strtoupper($correction['concept'] ?: $data['concept']);
                    $data['amount'] = $correction['amount'];
                    return $this->showInvoiceSummary($conversationId, $conversation, $data);
                }
            }
            return $this->resetToIdle($conversationId, $conversation,
                'Comprobante cancelado. Si deseas intentar de nuevo, solo dímelo.');
        }

        $correction = $this->extractConceptAndAmount($message);
        if ($correction && $correction['amount'] && $correction['amount'] > 0) {
            $data['items'][] = [
                'concept' => strtoupper($correction['concept'] ?: 'PRODUCTO'),
                'amount' => $correction['amount'],
            ];
            $data['concept'] = strtoupper($correction['concept'] ?: $data['concept']);
            $data['amount'] = $correction['amount'];
            return $this->showInvoiceSummary($conversationId, $conversation, $data);
        }

        return $this->buildResponse($conversation,
            'Por favor, confirma si deseas emitir el comprobante. Di "sí" para confirmar, "no" para cancelar, o agrega otro producto.');
    }

    private function handleAwaitingEmail($conversationId, $conversation, $message)
    {
        $data = $conversation['data'];
        $email = $this->extractEmail($message);

        if (!$email) {
            $clientEmail = $data['client']['email'] ?? null;
            if ($clientEmail && $this->isContactEmailIntent($message)) {
                $data['email'] = $clientEmail;
            } elseif ($clientEmail) {
                $data['email'] = $clientEmail;
            } else {
                return $this->buildResponse($conversation,
                    'No tengo un correo registrado para este cliente. ¿Puedes proporcionar un correo electrónico?');
            }
        } else {
            $data['email'] = $email;
        }

        $result = $this->createInvoice($conversationId, $data);

        if (!$result['success']) {
            Log::error('VoiceAssistant: Error creating invoice', ['error' => $result['message'], 'data' => $data]);
            return $this->resetToIdle($conversationId, $conversation,
                "Ocurrió un error al generar el comprobante: {$result['message']}. Por favor, intenta de nuevo.");
        }

        $data['comprobante'] = $result['comprobante'];
        $tipoLabel = ($data['tipo_documento_id'] ?? 1) === 3 ? 'Boleta' : 'Factura';

        return $this->transitionTo($conversationId, $conversation, self::STATE_DONE, $data,
            "{$tipoLabel} {$result['comprobante']['serie']}-{$result['comprobante']['numero']} generada con éxito y enviada a {$data['email']}. ¿Deseas registrar algo más?");
    }

    private function handleDone($conversationId, $conversation, $message)
    {
        $lower = strtolower(trim($message));

        $tipoDoc = 1;
        if (strpos($lower, 'boleta') !== false) {
            $tipoDoc = 3;
        }

        if ($this->isCreateInvoiceIntent($message) || $this->isAffirmative($message)) {
            $almacenId = $conversation['data']['almacen_id'] ?? null;
            return $this->transitionTo($conversationId, $conversation, self::STATE_AWAITING_RUC, [
                'tipo_documento_id' => $tipoDoc,
                'ruc' => null, 'partial_ruc' => '', 'almacen_id' => $almacenId,
                'client' => null, 'items' => [], 'product_options' => [], 'pending_item' => null,
                'concept' => null, 'amount' => null,
                'email' => null, 'comprobante' => null,
            ], 'Claro, dime el ' . ($tipoDoc === 3 ? 'DNI' : 'RUC') . ' del cliente para el nuevo comprobante.');
        }

        $almacenId = $conversation['data']['almacen_id'] ?? null;
        return $this->transitionTo($conversationId, $conversation, self::STATE_IDLE, [
            'tipo_documento_id' => 1,
            'ruc' => null, 'partial_ruc' => '', 'almacen_id' => $almacenId,
            'client' => null, 'items' => [], 'product_options' => [], 'pending_item' => null,
            'concept' => null, 'amount' => null,
            'email' => null, 'comprobante' => null,
        ], 'De nada. Que tengas un buen día. Cuando quieras generar otro comprobante, solo dímelo.');
    }

    private function showInvoiceSummary($conversationId, $conversation, $data)
    {
        $items = $data['items'];
        $total = array_sum(array_column($items, 'amount'));
        $data['total'] = $total;

        $lines = [];
        foreach ($items as $i => $item) {
            $lines[] = ($i + 1) . ". {$item['concept']} - S/ " . number_format($item['amount'], 2, '.', ',');
        }

        $summary = implode("\n", $lines);
        $totalFormatted = 'S/ ' . number_format($total, 2, '.', ',');
        $tipoLabel = ($data['tipo_documento_id'] ?? 1) === 3 ? 'Boleta' : 'Factura';
        $clientName = $data['client']['razon_social'] ?? 'CLIENTE';

        return $this->transitionTo($conversationId, $conversation, self::STATE_CONFIRMING_INVOICE, $data,
            "Resumen de {$tipoLabel} para {$clientName}:\n{$summary}\nTotal: {$totalFormatted}\n¿Confirmas y emito el comprobante?");
    }

    private function createInvoice($conversationId, $data)
    {
        try {
            DB::beginTransaction();

            $almacenId = $data['almacen_id'] ?? session('almacen');
            if (!$almacenId) {
                $almacen = Almacene::where('alm_estado', 1)->first();
                if (!$almacen) {
                    throw new \RuntimeException('No hay almacenes activos configurados.');
                }
                $almacenId = $almacen->alm_id;
            }

            $almacen = Almacene::findOrFail($almacenId);
            $tipoDocId = $data['tipo_documento_id'] ?? 1;

            $serie = SerNum::where('almacen_id', $almacenId)
                ->where('tipo_documento_id', $tipoDocId)
                ->value('serie');

            if (!$serie) {
                $serie = $tipoDocId === 3 ? 'B001' : 'F001';
            }

            $lastNumero = Comprobante::where('tipo_documento_id', $tipoDocId)
                ->where('alm_id', $almacenId)
                ->max('numero');

            $numero = ($lastNumero ?: 0) + 1;

            $itemsData = $data['items'] ?? [];
            if (empty($itemsData) && $data['amount']) {
                $itemsData[] = ['concept' => $data['concept'] ?? 'SERVICIO', 'amount' => $data['amount']];
            }

            $total = array_sum(array_column($itemsData, 'amount'));
            $igvRate = 0.18;
            $igv = round($total * ($igvRate / (1 + $igvRate)), 2);
            $subtotal = $total - $igv;

            $monedaId = 1;

            $comprobante = Comprobante::create([
                'alm_id' => $almacenId,
                'cliente_id' => $data['client']['id'],
                'direccion_cliente' => $data['client']['direccion'] ?? '',
                'tipo_documento_id' => $tipoDocId,
                'serie' => $serie,
                'numero' => $numero,
                'fecha_de_emision' => now()->timestamp,
                'fecha_de_vencimiento' => now()->timestamp,
                'moneda_id' => $monedaId,
                'tipo_de_cambio' => 1,
                'operacion_gratuita' => false,
                'operacion_cancelada' => false,
                'detraccion' => false,
                'descuento_global' => 0,
                'total_exonerada' => 0,
                'total_inafecta' => 0,
                'total_gravada' => $subtotal,
                'total_igv' => $igv,
                'total_gratuita' => 0,
                'total_otros_cargos' => 0,
                'total_descuentos' => 0,
                'total_a_pagar' => $total,
                'empresa_id' => $almacen->empresa_id ?? 1,
                'tipo_pago_id' => 1,
                'incluye_igv' => 1,
                'condicion_venta' => 'CONTADO',
                'observaciones' => 'CREADO POR ASISTENTE DE VOZ',
                'empleado_insert' => 1,
                'fecha_insert' => now(),
                'anulado' => 0,
                'eliminado' => 0,
                'comprobante_anticipo' => 0,
                'comprobante_anticipo_usado' => 0,
            ]);

            $tipoIgvGravado = TipoIgv::where('codigo', '10')->first();
            $igvRateForItems = $igvRate;

            foreach ($itemsData as $itemData) {
                $itemTotal = $itemData['amount'];
                $itemIgv = round($itemTotal * ($igvRateForItems / (1 + $igvRateForItems)), 2);
                $itemSubtotal = $itemTotal - $itemIgv;

                Item::create([
                    'producto_id' => 0,
                    'comprobante_id' => $comprobante->id,
                    'unidad_id' => 1,
                    'descripcion' => $itemData['concept'],
                    'cantidad' => 1,
                    'tipo_igv_id' => $tipoIgvGravado ? $tipoIgvGravado->id : 1,
                    'costo' => 0,
                    'precio_base' => $itemSubtotal,
                    'importe' => $itemTotal,
                    'subtotal' => $itemSubtotal,
                    'igv' => $itemIgv,
                    'total' => $itemTotal,
                    'eliminado' => 0,
                    'descuento' => 0,
                ]);
            }

            $empresa = Empresa::find($almacen->empresa_id);
            if (!$empresa) {
                $empresa = Empresa::first();
            }

            if ($empresa) {
                $comprobante->update(['empresa_id' => $empresa->id]);
                \App\Jobs\ReenviarComprobanteSunat::dispatch($comprobante->id, $empresa->id)
                    ->delay(now()->addSeconds(3));

                Log::info('VoiceAssistant: Invoice queued to SUNAT', [
                    'comprobante_id' => $comprobante->id,
                    'serie' => $comprobante->serie,
                    'numero' => $comprobante->numero,
                ]);
            }

            DB::commit();

            return [
                'success' => true,
                'comprobante' => [
                    'id' => $comprobante->id,
                    'serie' => $comprobante->serie,
                    'numero' => str_pad($comprobante->numero, 8, '0', STR_PAD_LEFT),
                    'total' => $total,
                    'cliente' => $data['client']['razon_social'],
                ],
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('VoiceAssistant: createInvoice failed', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    private function findOrLookupClient($ruc)
    {
        $entity = EntidadComercial::where('ruc', $ruc)->where('es_cliente', true)->first();

        if ($entity) {
            return [
                'id' => $entity->id,
                'ruc' => $entity->ruc,
                'razon_social' => $entity->razon_social,
                'direccion' => $entity->direccion,
                'email' => $entity->email,
                'telefono' => $entity->telefono,
            ];
        }

        try {
            $token = config('services.factiliza.token', '');
            if ($token) {
                $response = Http::timeout(15)->withHeaders([
                    'Authorization' => 'Bearer ' . $token,
                    'Accept' => 'application/json',
                ])->get("https://api.factiliza.com/pe/v1/ruc/info/{$ruc}");

                if ($response->successful()) {
                    $data = $response->json();
                    if (isset($data['ruc'])) {
                        $entity = EntidadComercial::create([
                            'ruc' => $data['ruc'],
                            'razon_social' => $data['razon_social'] ?? $data['nombre'] ?? 'SIN NOMBRE',
                            'direccion' => $data['direccion'] ?? $data['direccion_completa'] ?? '',
                            'es_cliente' => true,
                            'estado' => true,
                            'eliminado' => false,
                        ]);

                        return [
                            'id' => $entity->id,
                            'ruc' => $entity->ruc,
                            'razon_social' => $entity->razon_social,
                            'direccion' => $entity->direccion,
                            'email' => $entity->email,
                            'telefono' => $entity->telefono,
                        ];
                    }
                }
            }
        } catch (\Exception $e) {
            Log::warning('VoiceAssistant: SUNAT lookup failed', ['ruc' => $ruc, 'error' => $e->getMessage()]);
        }

        $entity = EntidadComercial::where('ruc', $ruc)->first();
        if ($entity) {
            return [
                'id' => $entity->id,
                'ruc' => $entity->ruc,
                'razon_social' => $entity->razon_social,
                'direccion' => $entity->direccion,
                'email' => $entity->email,
                'telefono' => $entity->telefono,
            ];
        }

        return null;
    }

    private function extractRuc($text, $currentPartial = '', $targetLen = 11)
    {
        $digitsOnly = preg_replace('/[^0-9]/', '', $text);

        if (strlen($digitsOnly) >= $targetLen) {
            return substr($digitsOnly, 0, $targetLen);
        }

        if (strlen($digitsOnly) > 0) {
            $combined = $currentPartial . $digitsOnly;
            if (strlen($combined) >= $targetLen) {
                return substr($combined, 0, $targetLen);
            }
            return $combined;
        }

        $wordsToDigits = $this->extractDigitsFromSpanishWords($text);
        if ($wordsToDigits !== '') {
            $combined = $currentPartial . $wordsToDigits;
            if (strlen($combined) >= $targetLen) {
                return substr($combined, 0, $targetLen);
            }
            return $combined;
        }

        if (!empty($currentPartial)) {
            return $currentPartial;
        }

        return null;
    }

    private function extractDigitsFromSpanishWords($text)
    {
        $normalized = strtolower(trim($text));
        $normalized = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $normalized
        );
        $normalized = preg_replace('/[^a-z\s]/', ' ', $normalized);
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        $normalized = trim($normalized);
        if (empty($normalized)) return '';

        $words = explode(' ', $normalized);

        $numberWords = [
            'cero' => '0', 'un' => '1', 'uno' => '1', 'una' => '1',
            'dos' => '2', 'tres' => '3', 'cuatro' => '4', 'cinco' => '5',
            'seis' => '6', 'siete' => '7', 'ocho' => '8', 'nueve' => '9',
            'diez' => '10', 'once' => '11', 'doce' => '12', 'trece' => '13',
            'catorce' => '14', 'quince' => '15',
            'veinte' => '20', 'treinta' => '30', 'cuarenta' => '40',
            'cincuenta' => '50', 'sesenta' => '60',
            'setenta' => '70', 'ochenta' => '80', 'noventa' => '90',
        ];

        $digits = '';
        $i = 0;

        while ($i < count($words)) {
            $word = $words[$i];

            if (preg_match('/^veinti([a-z]+)$/', $word, $m)) {
                $unit = $numberWords[$m[1]] ?? '0';
                $digits .= '2' . $unit;
                $i++;
                continue;
            }

            if (preg_match('/^dieci([a-z]+)$/', $word, $m)) {
                $unit = $numberWords[$m[1]] ?? '0';
                $digits .= '1' . $unit;
                $i++;
                continue;
            }

            if (isset($numberWords[$word])) {
                $num = $numberWords[$word];
                if ($i + 2 < count($words)
                    && $words[$i + 1] === 'y'
                    && isset($numberWords[$words[$i + 2]])) {
                    $tens = (int)$num;
                    $units = (int)$numberWords[$words[$i + 2]];
                    $digits .= (string)($tens + $units);
                    $i += 3;
                } else {
                    $digits .= $num;
                    $i++;
                }
            } else {
                $i++;
            }
        }

        return $digits;
    }

    private function extractEmail($text)
    {
        if (preg_match('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $text, $m)) {
            return $m[0];
        }
        return null;
    }

    private function extractConceptAndAmount($text)
    {
        $amount = $this->parseSpanishAmount($text);

        if ($amount === null || $amount <= 0) {
            return null;
        }

        $concept = $this->extractConcept($text, $amount);

        return ['concept' => $concept, 'amount' => $amount];
    }

    private function extractConcept($text, $amount)
    {
        $concept = $text;

        $concept = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:soles?)?\b/i', '', $concept);

        $amountWords = $this->getAmountWordsFromText($text);
        foreach ($amountWords as $word) {
            $concept = preg_replace('/\b' . preg_quote($word, '/') . '\b/i', '', $concept);
        }

        $concept = preg_replace('/\b(soles?|sol|s\/|mil|millones?|cientos?|pesos)\b/i', '', $concept);

        $concept = preg_replace('/\b(de)\s+(?=\d+)/i', '', $concept);

        $concept = preg_replace('/\b(por|del|para|un|una|el|la|los|las|y|a|con|al|en|su)\b/i', '', $concept);

        $concept = preg_replace('/[,\s]+$/', '', $concept);
        $concept = preg_replace('/^\s*[,;\s]+/', '', $concept);
        $concept = trim($concept);
        $concept = preg_replace('/\s+/', ' ', $concept);

        return $concept ?: 'SERVICIO GENERAL';
    }

    private function getAmountWordsFromText($text)
    {
        $normalized = strtolower(trim($text));
        $normalized = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'u', 'n'], $normalized);
        $normalized = preg_replace('/[^a-z\s]/', ' ', $normalized);
        $normalized = preg_replace('/\s+/', ' ', $normalized);
        $words = array_filter(explode(' ', $normalized));

        $numberWords = [
            'cero', 'un', 'uno', 'una', 'dos', 'tres', 'cuatro', 'cinco',
            'seis', 'siete', 'ocho', 'nueve',
            'diez', 'once', 'doce', 'trece', 'catorce', 'quince',
            'veinte', 'treinta', 'cuarenta', 'cincuenta',
            'sesenta', 'setenta', 'ochenta', 'noventa',
            'cien', 'ciento',
            'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
            'seiscientos', 'setecientos', 'ochocientos', 'novecientos',
            'mil', 'millon', 'millones',
        ];

        $found = [];
        foreach ($words as $word) {
            $cleanWord = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'u', 'n'], $word);
            if (in_array($cleanWord, $numberWords)) {
                $found[] = $word;
            }
        }

        return $found;
    }

    private function parseSpanishAmount($text)
    {
        if (preg_match('/S\/\.?\s*(\d+(?:[.,]\d+)?)/i', $text, $m)) {
            return (float) str_replace(',', '.', $m[1]);
        }

        preg_match_all('/\d+(?:[.,]\d+)?/', $text, $matches);
        $numbers = $matches[0];

        if (!empty($numbers)) {
            if (count($numbers) === 1) {
                return (float) str_replace(',', '.', $numbers[0]);
            }

            foreach ($numbers as $num) {
                if (preg_match('/\.\d{2}$/', $num)) {
                    return (float) str_replace(',', '.', $num);
                }
            }

            foreach ($numbers as $i => $num) {
                $pos = strpos($text, $num);
                $context = substr($text, max(0, $pos - 15), strlen($num) + 30);
                if (preg_match('/soles?/', strtolower($context))) {
                    return (float) str_replace(',', '.', $num);
                }
            }

            $last = end($numbers);
            return (float) str_replace(',', '.', $last);
        }

        $clean = strtolower(trim($text));
        $clean = str_replace(['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'], ['a', 'e', 'i', 'o', 'u', 'u', 'n'], $clean);
        $clean = preg_replace('/\b(soles?|sol|s\/|con|de|por|del|al|el|la|los|las|un|una|y|a|e|o|que|se|para)\b/', ' ', $clean);
        $clean = preg_replace('/[^a-z\s]/', ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', $clean);
        $clean = trim($clean);

        if (empty($clean)) {
            return null;
        }

        $words = explode(' ', $clean);

        $units = [
            'cero' => 0, 'un' => 1, 'uno' => 1, 'una' => 1,
            'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5,
            'seis' => 6, 'siete' => 7, 'ocho' => 8, 'nueve' => 9,
        ];

        $specials = [
            'diez' => 10, 'once' => 11, 'doce' => 12, 'trece' => 13,
            'catorce' => 14, 'quince' => 15, 'veinte' => 20,
        ];

        $tens = [
            'treinta' => 30, 'cuarenta' => 40, 'cincuenta' => 50,
            'sesenta' => 60, 'setenta' => 70, 'ochenta' => 80, 'noventa' => 90,
        ];

        $hundreds = [
            'cien' => 100, 'ciento' => 100,
            'doscientos' => 200, 'trescientos' => 300, 'cuatrocientos' => 400,
            'quinientos' => 500, 'seiscientos' => 600, 'setecientos' => 700,
            'ochocientos' => 800, 'novecientos' => 900,
        ];

        $allSimple = array_merge($units, $specials, $tens, $hundreds);

        $total = 0;
        $current = 0;

        foreach ($words as $word) {
            if (preg_match('/^dieci([a-z]+)$/', $word, $m)) {
                $current += 10 + ($units[$m[1]] ?? 0);
                continue;
            }

            if (preg_match('/^veinti([a-z]+)$/', $word, $m)) {
                $current += 20 + ($units[$m[1]] ?? 0);
                continue;
            }

            if (isset($allSimple[$word])) {
                $current += $allSimple[$word];
                continue;
            }

            if ($word === 'mil') {
                $total += ($current ?: 1) * 1000;
                $current = 0;
                continue;
            }

            if ($word === 'millon' || $word === 'millones') {
                $total += ($current ?: 1) * 1000000;
                $current = 0;
                continue;
            }
        }

        $total += $current;

        return $total > 0 ? $total : null;
    }

    private function hasConceptWords($message, $extractedAmount)
    {
        if (!$extractedAmount) return true;

        $text = strtolower(trim($message));

        $textWithoutDigits = preg_replace('/\b\d+(?:[.,]\d+)?\b/', '', $text);
        $textWithoutDigits = preg_replace('/\b(soles?|sol|s\/|por|del|para|un|una|el|la|los|las|y|a|con|al|en|su)\b/i', '', $textWithoutDigits);
        $textWithoutDigits = preg_replace('/[^a-záéíóúñ\s]/', ' ', $textWithoutDigits);
        $textWithoutDigits = trim(preg_replace('/\s+/', ' ', $textWithoutDigits));

        $amountWords = $this->getAmountWordsFromText($text);
        foreach ($amountWords as $word) {
            $textWithoutDigits = str_replace($word, '', $textWithoutDigits);
        }
        $textWithoutDigits = trim(preg_replace('/\s+/', ' ', $textWithoutDigits));

        return strlen($textWithoutDigits) > 2;
    }

    private function isNoMoreItems($message)
    {
        $lower = strtolower(trim($message));
        return preg_match('/\b(no\s*(?:mas|es todo|eso es todo|gracias)?|ya|terminamos?|listo|finalizar)\b/i', $lower);
    }

    private function isCreateInvoiceIntent($message)
    {
        $lower = strtolower(trim($message));
        $intents = [
            'generar factura', 'crear factura', 'nueva factura', 'hacer factura',
            'emitir factura', 'sacar factura', 'factura',
            'generar boleta', 'crear boleta', 'nueva boleta', 'hacer boleta',
            'emitir boleta', 'sacar boleta', 'boleta',
            'si', 'otra factura', 'otro comprobante', 'otra boleta',
            'si, otra', 'si otra', 'otro',
        ];

        foreach ($intents as $intent) {
            if ($lower === $intent || strpos($lower, $intent) !== false) {
                return true;
            }
        }

        return false;
    }

    private function isCancelIntent($message)
    {
        $lower = strtolower(trim($message));
        $intents = ['cancelar', 'cancelar operacion', 'cancelar operación', 'no gracias',
            'no, gracias', 'dejalo', 'déjalo', 'olvidalo', 'olvídalo',
            'no, eso es todo', 'nada mas', 'nada más', 'eso es todo', 'no es todo'];

        return in_array($lower, $intents);
    }

    private function isAffirmative($message)
    {
        $lower = strtolower(trim($message));
        $lowerClean = preg_replace('/[^a-záéíóúñ\s]/', '', $lower);
        $lowerClean = trim(preg_replace('/\s+/', ' ', $lowerClean));

        $affirmations = [
            'si', 'sí', 'yes', 'yep', 'sip', 'correcto', 'confirmar',
            'de acuerdo', 'ok', 'okay', 'dale', 'adelante',
            'claro', 'por supuesto', 'confirmado',
            'si ese es', 'si esa es', 'si ese', 'si esa',
            'si, ese es', 'si, esa es',
            'si correcto', 'sí correcto',
            'si, correcto', 'sí, correcto',
            'esta bien', 'está bien', 'perfecto',
            'continua', 'continue', 'sigue', 'seguir',
            'si continua', 'sí continua', 'si continue', 'si continuar',
        ];

        return in_array($lowerClean, $affirmations) || in_array($lower, $affirmations);
    }

    private function isAskingProducts($message)
    {
        $lower = strtolower(trim($message));
        $patterns = [
            'presentaciones', 'precios', 'productos', 'que tienen',
            'que venden', 'lista', 'catalogo', 'catálogo',
            'me puedes decir', 'me podrias decir', 'me podría decir',
            'que hay', 'cuales son', 'cuáles son',
        ];

        foreach ($patterns as $pattern) {
            if (strpos($lower, $pattern) !== false) {
                return true;
            }
        }
        return false;
    }

    private function isCorrectionOfLastItem($message, $items)
    {
        if (empty($items)) return false;

        $lower = strtolower(trim($message));
        $correctionPhrases = [
            'es el', 'es la', 'es de', 'corregir', 'rectificar',
            'tamaño', 'medida', 'presentacion', 'presentación',
            'el precio es', 'el monto es', 'cuesta',
            'disculpa', 'perdon', 'perdón', 'error',
        ];

        foreach ($correctionPhrases as $phrase) {
            if (strpos($lower, $phrase) !== false) {
                return true;
            }
        }

        $lastConcept = strtolower($items[count($items) - 1]['concept'] ?? '');
        $lastWords = explode(' ', $lastConcept);
        $significantWords = array_filter($lastWords, function ($w) {
            return strlen($w) > 3 && !in_array($w, ['para', 'con', 'por', 'del']);
        });

        $matchCount = 0;
        foreach ($significantWords as $word) {
            if (strpos($lower, $word) !== false) {
                $matchCount++;
            }
        }

        return $matchCount >= 1;
    }

    private function isNegative($message)
    {
        $lower = strtolower(trim($message));
        $lowerClean = preg_replace('/[^a-záéíóúñ\s]/', '', $lower);
        $lowerClean = trim(preg_replace('/\s+/', ' ', $lowerClean));

        $negations = [
            'no', 'nop', 'nope', 'incorrecto',
            'equivocado', 'no es correcto', 'no es ese',
            'no, incorrecto', 'no, equivocado', 'error', 'mal',
            'no ese', 'no esa',
        ];

        return in_array($lowerClean, $negations) || in_array($lower, $negations);
    }

    private function isContactEmailIntent($message)
    {
        $lower = strtolower(trim($message));
        $intents = ['contacto', 'de contacto', 'al de contacto', 'al correo de contacto',
            'registrado', 'al registrado', 'al correo registrado',
            'al que está registrado', 'el de contacto', 'el registrado',
            'su correo', 'el de la empresa', 'de la empresa',
            'el que tiene', 'su email', 'su correo electronico',
        ];

        foreach ($intents as $intent) {
            if (strpos($lower, $intent) !== false) {
                return true;
            }
        }
        return false;
    }

    private function resetToIdle($conversationId, $conversation, $message)
    {
        $almacenId = $conversation['data']['almacen_id'] ?? null;
        return $this->transitionTo($conversationId, $conversation, self::STATE_IDLE, [
            'tipo_documento_id' => 1,
            'ruc' => null, 'partial_ruc' => '', 'almacen_id' => $almacenId,
            'client' => null, 'items' => [], 'product_options' => [], 'pending_item' => null,
            'concept' => null, 'amount' => null,
            'email' => null, 'comprobante' => null,
        ], $message);
    }

    private function transitionTo($conversationId, $conversation, $newState, $data, $response)
    {
        $conversation['state'] = $newState;
        $conversation['data'] = $data;
        $conversation['updated_at'] = now()->toIso8601String();
        Cache::put("voice_assistant:{$conversationId}", $conversation, $this->cacheTtl);

        return $this->buildResponse($conversation, $response, $newState);
    }

    private function buildResponse($conversation, $text, $overrideState = null)
    {
        $data = $conversation['data'];
        return [
            'response' => $text,
            'state' => $overrideState ?? $conversation['state'],
            'data' => [
                'has_client' => !is_null($data['client']),
                'client_name' => $data['client']['razon_social'] ?? null,
                'item_count' => count($data['items'] ?? []),
                'items' => $data['items'] ?? [],
                'total' => array_sum(array_column($data['items'] ?? [], 'amount')),
                'has_invoice' => !is_null($data['comprobante']),
                'invoice' => $data['comprobante'] ?? null,
                'product_options' => $data['product_options'] ?? [],
            ],
        ];
    }
}
