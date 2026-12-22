<?php

namespace App\Http\Controllers\Pasteleria;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ProductoEcommerce;
use App\Models\ProductoUnidad;
use Illuminate\Support\Str;

class PasteleriaController extends Controller
{
    /**
     * Página principal de la pastelería (catálogo / cotizador)
     */
    public function index()
    {
        $catalogo = $this->construirCatalogo();

        return view('pasteleria.index', [
            'catalogo' => $catalogo,
            'destacados' => $this->construirDestacados($catalogo),
        ]);
    }

    /**
     * Construye el catálogo jerárquico:
     * categoría (POS mapeada a config) -> sabor (producto padre) -> tamaños (variantes)
     */
    private function construirCatalogo(): array
    {
        $categorias = config('pasteleria.categorias', []);
        $placeholders = [
            'cake/images/product1.jpg',
            'cake/images/product2.jpg',
            'cake/images/product3.jpg',
            'cake/images/product4.jpg',
            'cake/images/product5.jpg',
        ];

        $catalogo = [];

        foreach ($categorias as $cat) {
            $productos = Producto::with(['variantes' => function ($q) {
                $q->where('prod_estado', 1);
            }])
                ->where('prod_estado', 1)
                ->where('prod_es_insumo', 0)
                ->whereNull('prod_padre_id')
                ->where('prod_categoria_id', $cat['pos_id'])
                ->orderBy('prod_orden')
                ->orderBy('prod_nombre')
                ->get();

            if ($productos->isEmpty()) {
                continue;
            }

            $ids = $productos->pluck('prod_id')
                ->merge($productos->pluck('variantes')->flatten()->pluck('prod_id'))
                ->unique()
                ->values();

            $ecom = ProductoEcommerce::whereIn('producto_id', $ids)
                ->get()
                ->keyBy('producto_id');

            $unidades = ProductoUnidad::whereIn('prod_id', $ids)
                ->get()
                ->groupBy('prod_id');

            $sabores = [];

            foreach ($productos as $producto) {
                $imagen = $this->imagenDeEcommerce($ecom, $producto->prod_id);

                if (!$imagen) {
                    foreach ($producto->variantes as $variante) {
                        $imagen = $this->imagenDeEcommerce($ecom, $variante->prod_id);
                        if ($imagen) {
                            break;
                        }
                    }
                }

                if (!$imagen) {
                    $imagen = $placeholders[abs(crc32($producto->prod_nombre)) % count($placeholders)];
                }

                $tamaniosDetalle = $this->tamaniosDetalle($producto, $unidades);
                $this->ordenarTamaniosDetalle($tamaniosDetalle);

                $precios = array_filter(array_column($tamaniosDetalle, 'precio'), function ($p) {
                    return $p !== null;
                });
                $precioDesde = $precios ? round(min($precios), 2) : null;

                $sabores[] = [
                    'id' => $producto->prod_id,
                    'nombre' => $producto->prod_nombre,
                    'descripcion' => $this->descripcionParaSabor($producto, $cat),
                    'imagen' => asset($imagen),
                    'tamanios' => array_column($tamaniosDetalle, 'label'),
                    'tamanios_detalle' => $tamaniosDetalle,
                    'precio_desde' => $precioDesde,
                ];
            }

            $catalogo[] = [
                'slug' => $cat['slug'],
                'nombre' => $cat['nombre'],
                'descripcion' => $cat['descripcion'] ?? '',
                'icono' => $cat['icono'] ?? 'fa-birthday-cake',
                'color' => $cat['color'] ?? '#763932',
                'sabores' => $sabores,
            ];
        }

        return $catalogo;
    }

    /**
     * 4 productos destacados para el carrusel orbital del hero
     */
    private function construirDestacados(array $catalogo): array
    {
        $destacados = [];
        $usados = [];
        $heroConfig = config('pasteleria.hero', []);

        $normalizar = function ($texto) {
            return mb_strtolower(Str::ascii(trim((string) $texto)));
        };

        // 1. Sabores configurados para el hero (con su imagen e ingredientes)
        foreach ($heroConfig as $nombre => $config) {
            $encontrado = null;
            $categoria = null;

            foreach ($catalogo as $cat) {
                foreach ($cat['sabores'] as $sabor) {
                    if ($normalizar($sabor['nombre']) === $normalizar($nombre)) {
                        $encontrado = $sabor;
                        $categoria = $cat;
                        break 2;
                    }
                }
            }

            if (!$encontrado) {
                continue;
            }

            $destacados[] = $encontrado + [
                'categoria' => $categoria['nombre'],
                'categoria_slug' => $categoria['slug'],
                'hero_img' => $config['imagen'] ?? null,
                'ingredientes' => $config['ingredientes'] ?? [],
            ];
            $usados[$encontrado['id']] = true;

            if (count($destacados) >= 4) {
                break;
            }
        }

        // 2. Completar con otros sabores de Tortas si faltan
        $tortas = collect($catalogo)->firstWhere('slug', 'tortas') ?? ($catalogo[0] ?? null);

        if ($tortas && count($destacados) < 4) {
            foreach ($tortas['sabores'] as $sabor) {
                if (isset($usados[$sabor['id']])) {
                    continue;
                }

                $destacados[] = $sabor + [
                    'categoria' => $tortas['nombre'],
                    'categoria_slug' => $tortas['slug'],
                    'hero_img' => null,
                    'ingredientes' => [],
                ];
                $usados[$sabor['id']] = true;

                if (count($destacados) >= 4) {
                    break;
                }
            }
        }

        return $destacados;
    }

    /**
     * Tamaños (label + precio) del sabor a partir de sus variantes / unidades
     */
    private function tamaniosDetalle(Producto $producto, $unidades): array
    {
        $detalle = [];

        if ($producto->variantes->isNotEmpty()) {
            foreach ($producto->variantes as $variante) {
                $label = trim((string) $variante->prod_presentacion);
                $label = $label !== '' ? $label : 'Único';

                $detalle[] = [
                    'label' => $label,
                    'precio' => $this->precioDeUnidades($unidades->get($variante->prod_id)),
                ];
            }

            // Evitar labels duplicados; conservar el primero con precio
            $agrupado = [];
            foreach ($detalle as $item) {
                $label = $item['label'];
                if (!isset($agrupado[$label])) {
                    $agrupado[$label] = $item;
                } elseif ($agrupado[$label]['precio'] === null && $item['precio'] !== null) {
                    $agrupado[$label]['precio'] = $item['precio'];
                }
            }

            return array_values($agrupado);
        }

        return [[
            'label' => 'Único',
            'precio' => $this->precioDeUnidades($unidades->get($producto->prod_id)),
        ]];
    }

    /**
     * Precio de la presentación completa (unidad con mayor factor de conversión)
     */
    private function precioDeUnidades($unidades): ?float
    {
        if (!$unidades || $unidades->isEmpty()) {
            return null;
        }

        $unidad = $unidades->sortByDesc('factor_conversion')->first();
        $precio = (float) ($unidad->precio ?? 0);

        return $precio > 0 ? round($precio, 2) : null;
    }

    private function imagenDeEcommerce($ecom, int $prodId): ?string
    {
        $pe = $ecom[$prodId] ?? null;
        if (!$pe || empty($pe->imagenes) || !is_array($pe->imagenes)) {
            return null;
        }

        $primera = $pe->imagenes[0] ?? null;

        return is_string($primera) && trim($primera) !== '' ? $primera : null;
    }

    private function descripcionParaSabor(Producto $producto, array $categoria): string
    {
        $nombre = $producto->prod_nombre;
        $catNombre = $categoria['nombre'] ?? 'Pastelería';

        if (($categoria['slug'] ?? '') === 'tortas') {
            return "Deliciosa torta {$nombre}, preparada artesanalmente y hecha a pedido. Elige el tamaño y envía tu cotización por WhatsApp.";
        }

        return "{$nombre} — {$catNombre} artesanal, hecho a pedido. Envía tu cotización por WhatsApp y recógelo en tu local más cercano.";
    }

    /**
     * Ordena los tamaños por su valor numérico (Ø 18, Ø 22, Ø 26, 32x24...)
     */
    private function ordenarTamaniosDetalle(array &$tamanios): void
    {
        usort($tamanios, function ($a, $b) {
            $na = preg_match('/\d+(?:[.,]\d+)?/', $a['label'], $ma) ? (float) str_replace(',', '.', $ma[0]) : PHP_INT_MAX;
            $nb = preg_match('/\d+(?:[.,]\d+)?/', $b['label'], $mb) ? (float) str_replace(',', '.', $mb[0]) : PHP_INT_MAX;

            if ($na === $nb) {
                return strcasecmp($a['label'], $b['label']);
            }

            return $na <=> $nb;
        });
    }
}
