<?php

namespace Database\Seeders;

use App\Models\Categorium;
use App\Models\Medida;
use App\Models\Producto;
use App\Models\ProductoUnidad;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class RecetasBomberrySeeder extends Seeder
{
    private array $medidas = [];

    private int $catInsumos = 0;

    private int $catTortas = 0;

    private array $productos = [];

    private int $recetasCreadas = 0;

    public function run(): void
    {
        $this->catInsumos = (int) (Categorium::where('cat_nombre', 'Insumos')->value('cat_id')
            ?? Categorium::orderBy('cat_id')->value('cat_id'));
        $this->catTortas = (int) (Categorium::where('cat_nombre', 'Tortas')->value('cat_id')
            ?? Categorium::where('cat_nombre', 'like', '%Torta%')->value('cat_id')
            ?? 12);

        foreach (Medida::all() as $medida) {
            $this->medidas[$medida->medida_codigo_unidad] = (int) $medida->medida_id;
        }

        DB::transaction(function () {
            $this->crearInsumos();
            $this->crearPreparaciones();
            $this->crearKekes();
            $this->crearRecetasTortas();
        });

        if ($this->command) {
            $this->command->info("Recetas generadas/actualizadas: {$this->recetasCreadas}");
        }
    }

    private function medidaId(string $codigo): int
    {
        if (! isset($this->medidas[$codigo])) {
            throw new RuntimeException("No existe la medida {$codigo}");
        }

        return $this->medidas[$codigo];
    }

    private function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $texto = strtr($texto, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
            'ü' => 'u', 'ñ' => 'n', 'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        ]);

        return preg_replace('/\s+/', ' ', $texto);
    }

    private function upsertProductoBase(string $nombre, string $prefijo): Producto
    {
        $objetivo = $this->normalizar($nombre);
        $producto = null;
        foreach (Producto::all() as $candidato) {
            if ($this->normalizar($candidato->prod_nombre) === $objetivo) {
                $producto = $candidato;
                break;
            }
        }

        if (! $producto) {
            $producto = new Producto();
            $producto->prod_codigo = $prefijo.'-'.strtoupper(Str::random(6));
            $producto->prod_nombre = $nombre;
            $producto->prod_stock = 0;
            $producto->prod_cantidad_minima = 0;
            $producto->prod_venta_rapida = 0;
        }

        $producto->prod_estado = 1;
        $producto->prod_categoria_id = $this->catInsumos;
        $producto->prod_es_insumo = 1;
        $producto->save();

        return $producto;
    }

    private function upsertUnidad(Producto $producto, string $medidaCodigo, float $factor, float $costo): ProductoUnidad
    {
        $medidaId = $this->medidaId($medidaCodigo);
        $unidad = ProductoUnidad::where('prod_id', $producto->prod_id)
            ->where('medida_id', $medidaId)
            ->first();

        if (! $unidad) {
            $unidad = new ProductoUnidad();
            $unidad->prod_id = $producto->prod_id;
            $unidad->medida_id = $medidaId;
            $unidad->precio = 0;
        }

        $unidad->factor_conversion = $factor;
        $unidad->costo = $costo;
        if ($unidad->precio === null) {
            $unidad->precio = 0;
        }
        $unidad->save();

        return $unidad;
    }

    private function upsertInsumo(string $key, string $nombre, string $baseCodigo, float $costoBase, int $manejaStock = 1, array $presentaciones = []): Producto
    {
        $producto = $this->upsertProductoBase($nombre, 'INS');
        $producto->prod_es_preparacion = 0;
        $producto->prod_maneja_stock = $manejaStock;
        $producto->save();

        $this->upsertUnidad($producto, $baseCodigo, 1, $costoBase);

        foreach ($presentaciones as [$codigo, $factor, $costo]) {
            $this->upsertUnidad($producto, $codigo, (float) $factor, (float) $costo);
        }

        $this->productos[$key] = $producto;

        return $producto;
    }

    private function buscarInsumo(string $key): Producto
    {
        if (! isset($this->productos[$key])) {
            throw new RuntimeException("Insumo no registrado en el seeder: {$key}");
        }

        return $this->productos[$key];
    }

    private function crearInsumos(): void
    {
        $this->upsertInsumo('harina', 'HARINA DE TRIGO', 'GRM', 0.0028, 1, [['BG', 50000, 140]]);
        $this->upsertInsumo('leche_polvo', 'LECHE EN POLVO', 'GRM', 0.025, 1, [['BG', 1000, 25]]);
        $this->upsertInsumo('polvo_hornear', 'POLVO DE HORNEAR', 'GRM', 0.012, 1, [['BG', 1000, 12]]);
        $this->upsertInsumo('azucar', 'AZUCAR', 'GRM', 0.0045, 1, [['BG', 50000, 225]]);
        $this->upsertInsumo('azucar_rubia', 'AZUCAR RUBIA', 'GRM', 0.005, 1, [['BG', 50000, 250]]);
        $this->upsertInsumo('sal', 'SAL', 'GRM', 0.0015, 1, [['BG', 1000, 1.5]]);
        $this->upsertInsumo('goma', 'GOMA XANTANA', 'GRM', 0.045, 1, [['BG', 1000, 45]]);
        $this->upsertInsumo('huevo', 'HUEVO', 'GRM', 0.012, 1, [['KGM', 1000, 12]]);
        $this->upsertInsumo('aceite', 'ACEITE', 'GRM', 0.009783, 1, [['LTR', 920, 9]]);
        $this->upsertInsumo('agua', 'AGUA', 'GRM', 0.0, 0);
        $this->upsertInsumo('mantequilla', 'MANTEQUILLA', 'GRM', 0.01, 1, [['KGM', 1000, 10]]);
        $this->upsertInsumo('esencia_mantequilla', 'ESENCIA DE MANTEQUILLA', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('esencia_leche', 'ESENCIA DE LECHE', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('esencia_vainilla', 'ESENCIA DE VAINILLA', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('esencia_naranja', 'ESENCIA DE NARANJA', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('esencia_chocolate', 'ESENCIA DE CHOCOLATE', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('esencia_menta', 'ESENCIA DE MENTA', 'GRM', 0.03, 1, [['BO', 500, 15]]);
        $this->upsertInsumo('bicarbonato', 'BICARBONATO DE SODIO', 'GRM', 0.008, 1, [['BG', 1000, 8]]);
        $this->upsertInsumo('cocoa', 'COCOA', 'GRM', 0.025, 1, [['BG', 1000, 25]]);
        $this->upsertInsumo('almibar', 'ALMIBAR', 'GRM', 0.006, 0);
        $this->upsertInsumo('limon', 'LIMON', 'NIU', 0.5, 1);
        $this->upsertInsumo('pina', 'PIÑA', 'NIU', 6.0, 1);
        $this->upsertInsumo('mezcla_biscochuelo', 'MEZCLA DE BISCOCHUELO', 'GRM', 0.012, 1, [['BG', 5000, 60]]);
        $this->upsertInsumo('crema_batir', 'CREMA PARA BATIR', 'GRM', 0.025, 1, [['LTR', 1000, 25]]);

        $this->upsertInsumo('manjar', 'MANJAR BLANCO', 'GRM', 0.012, 1, [['BG', 1000, 12]]);
        $this->upsertInsumo('chocolate_cobertura', 'CHOCOLATE COBERTURA', 'GRM', 0.025, 1, [['BG', 1000, 25]]);
        $this->upsertInsumo('pulpa_lucuma', 'PULPA DE LUCUMA', 'GRM', 0.02, 1, [['BG', 1000, 20]]);
        $this->upsertInsumo('pulpa_fresa', 'PULPA DE FRESA', 'GRM', 0.01, 1, [['BG', 1000, 10]]);
        $this->upsertInsumo('pulpa_maracuya', 'PULPA DE MARACUYA', 'GRM', 0.015, 1, [['BG', 1000, 15]]);
        $this->upsertInsumo('pulpa_guanabana', 'PULPA DE GUANABANA', 'GRM', 0.012, 1, [['BG', 1000, 12]]);
        $this->upsertInsumo('leche_evaporada', 'LECHE EVAPORADA', 'GRM', 0.005, 1, [['CA', 400, 2.0]]);
        $this->upsertInsumo('leche_condensada', 'LECHE CONDENSADA', 'GRM', 0.007, 1, [['CA', 400, 2.8]]);
        $this->upsertInsumo('crema_leche', 'CREMA DE LECHE', 'GRM', 0.012, 1, [['LTR', 1000, 12]]);
        $this->upsertInsumo('cafe', 'CAFE SOLUBLE', 'GRM', 0.04, 1, [['BG', 250, 10]]);
        $this->upsertInsumo('coco_rallado', 'COCO RALLADO', 'GRM', 0.01, 1, [['BG', 1000, 10]]);
        $this->upsertInsumo('leche_coco', 'LECHE DE COCO', 'GRM', 0.006, 1, [['CA', 400, 2.4]]);
        $this->upsertInsumo('galleta_oreo', 'GALLETA OREO', 'GRM', 0.014, 1, [['BG', 1000, 14]]);
    }

    private function unidadBase(Producto $producto): ProductoUnidad
    {
        $unidad = ProductoUnidad::where('prod_id', $producto->prod_id)
            ->get()
            ->first(fn ($u) => abs((float) $u->factor_conversion - 1) < 0.00001);

        if (! $unidad) {
            throw new RuntimeException("El producto {$producto->prod_nombre} no tiene unidad base (factor 1).");
        }

        return $unidad;
    }

    private function unidadPrincipal(Producto $producto): ProductoUnidad
    {
        $unidades = ProductoUnidad::where('prod_id', $producto->prod_id)->get();

        if ($unidades->isEmpty()) {
            $unidad = new ProductoUnidad();
            $unidad->prod_id = $producto->prod_id;
            $unidad->medida_id = $this->medidaId('NIU');
            $unidad->factor_conversion = 1;
            $unidad->precio = 0;
            $unidad->costo = 0;
            $unidad->save();

            return $unidad;
        }

        $niuId = $this->medidaId('NIU');
        $unidadNiu = $unidades
            ->filter(fn ($u) => (int) $u->medida_id === $niuId)
            ->sortByDesc('precio')
            ->first();

        if ($unidadNiu) {
            return $unidadNiu;
        }

        return $unidades->first(fn ($u) => abs((float) $u->factor_conversion - 1) < 0.00001)
            ?? $unidades->sortBy('factor_conversion')->first();
    }

    private function upsertReceta(Producto $producto, string $nombre, float $cantidadBase, ProductoUnidad $unidadReceta, string $descripcion, array $detalles): Receta
    {
        $receta = Receta::where('producto_id', $producto->prod_id)
            ->orderByDesc('activa')
            ->orderBy('id')
            ->first();

        if (! $receta) {
            $receta = new Receta();
            $receta->producto_id = $producto->prod_id;
        }

        $receta->nombre = $nombre;
        $receta->cantidad_base = $cantidadBase;
        $receta->unidad_id = $unidadReceta->prod_unidad_id;
        $receta->descripcion = $descripcion;
        $receta->activa = 1;
        $receta->save();

        $receta->detalles()->delete();

        foreach ($detalles as $detalle) {
            if ($detalle[0] instanceof Producto) {
                $insumo = $detalle[0];
            } else {
                $insumo = $this->buscarInsumo($detalle[0]);
            }

            $unidadDetalle = $detalle[2] ?? $this->unidadBase($insumo);

            RecetaDetalle::create([
                'receta_id' => $receta->id,
                'insumo_id' => $insumo->prod_id,
                'unidad_id' => $unidadDetalle->prod_unidad_id,
                'cantidad' => (float) $detalle[1],
            ]);
        }

        $this->recetasCreadas++;

        return $receta;
    }

    private function upsertPreparacion(string $key, string $nombre, float $cantidadBase, array $detalles): Producto
    {
        $producto = $this->upsertProductoBase($nombre, 'PREP');
        $producto->prod_es_preparacion = 1;
        $producto->prod_maneja_stock = 1;
        $producto->save();

        $unidadBase = $this->upsertUnidad($producto, 'GRM', 1, 0);
        $this->productos[$key] = $producto;

        $this->upsertReceta(
            $producto,
            $nombre.' - Receta',
            $cantidadBase,
            $unidadBase,
            'Preparación (semi-elaborado). Fórmula base estándar; ajustar según producción real.',
            $detalles
        );

        return $producto;
    }

    private function crearPreparaciones(): void
    {
        $this->upsertPreparacion('base_biscochuelo', 'BASE DE BISCOCHUELO', 8500, [
            [$this->buscarInsumo('mezcla_biscochuelo'), 5000],
            [$this->buscarInsumo('huevo'), 2500],
            [$this->buscarInsumo('agua'), 1000],
        ]);

        $this->upsertPreparacion('base_chocolate', 'BASE CHOCOLATE (MEZCLA SECA)', 7815, [
            [$this->buscarInsumo('harina'), 3380],
            [$this->buscarInsumo('leche_polvo'), 150],
            [$this->buscarInsumo('polvo_hornear'), 80],
            [$this->buscarInsumo('bicarbonato'), 80],
            [$this->buscarInsumo('cocoa'), 450],
            [$this->buscarInsumo('almibar'), 50],
            [$this->buscarInsumo('azucar_rubia'), 3530],
            [$this->buscarInsumo('goma'), 25],
            [$this->buscarInsumo('sal'), 30],
            [$this->buscarInsumo('esencia_mantequilla'), 20],
            [$this->buscarInsumo('esencia_chocolate'), 20],
        ]);

        $this->upsertPreparacion('crema_chantilly', 'CREMA CHANTILLY', 1100, [
            [$this->buscarInsumo('crema_batir'), 1000],
            [$this->buscarInsumo('azucar'), 100],
        ]);

        $this->upsertPreparacion('crema_chocolate', 'CREMA DE CHOCOLATE', 1150, [
            [$this->buscarInsumo('crema_batir'), 500],
            [$this->buscarInsumo('chocolate_cobertura'), 500],
            [$this->buscarInsumo('azucar'), 100],
            [$this->buscarInsumo('mantequilla'), 50],
        ]);

        $this->upsertPreparacion('relleno_lucuma', 'RELLENO DE LUCUMA', 1000, [
            [$this->buscarInsumo('pulpa_lucuma'), 700],
            [$this->buscarInsumo('azucar'), 150],
            [$this->buscarInsumo('crema_batir'), 150],
        ]);

        $this->upsertPreparacion('relleno_fresa', 'RELLENO DE FRESA', 1000, [
            [$this->buscarInsumo('pulpa_fresa'), 650],
            [$this->buscarInsumo('azucar'), 150],
            [$this->buscarInsumo('crema_batir'), 200],
        ]);

        $this->upsertPreparacion('relleno_maracuya', 'RELLENO DE MARACUYA', 1000, [
            [$this->buscarInsumo('pulpa_maracuya'), 600],
            [$this->buscarInsumo('azucar'), 150],
            [$this->buscarInsumo('crema_batir'), 200],
            [$this->buscarInsumo('agua'), 50],
        ]);

        $this->upsertPreparacion('relleno_guanabana', 'RELLENO DE GUANABANA', 1000, [
            [$this->buscarInsumo('pulpa_guanabana'), 700],
            [$this->buscarInsumo('azucar'), 150],
            [$this->buscarInsumo('crema_batir'), 150],
        ]);

        $this->upsertPreparacion('mezcla_tres_leches', 'MEZCLA TRES LECHES', 1000, [
            [$this->buscarInsumo('leche_evaporada'), 400],
            [$this->buscarInsumo('leche_condensada'), 400],
            [$this->buscarInsumo('crema_leche'), 200],
        ]);

        $this->upsertPreparacion('crema_cafe', 'CREMA DE CAFE (MOKA)', 650, [
            [$this->buscarInsumo('crema_batir'), 500],
            [$this->buscarInsumo('azucar'), 100],
            [$this->buscarInsumo('cafe'), 20],
            [$this->buscarInsumo('cocoa'), 30],
        ]);

        $this->upsertPreparacion('crema_coco', 'CREMA DE COCO', 1000, [
            [$this->buscarInsumo('crema_batir'), 500],
            [$this->buscarInsumo('coco_rallado'), 200],
            [$this->buscarInsumo('leche_coco'), 200],
            [$this->buscarInsumo('azucar'), 100],
        ]);

        $this->upsertPreparacion('crema_menta', 'CREMA DE MENTA', 610, [
            [$this->buscarInsumo('crema_batir'), 500],
            [$this->buscarInsumo('azucar'), 100],
            [$this->buscarInsumo('esencia_menta'), 10],
        ]);

        $this->upsertPreparacion('crema_oreo', 'CREMA OREO', 800, [
            [$this->buscarInsumo('crema_batir'), 500],
            [$this->buscarInsumo('azucar'), 100],
            [$this->buscarInsumo('galleta_oreo'), 200],
        ]);
    }

    private function productoPorNombre(string $nombre): ?Producto
    {
        $objetivo = $this->normalizar($nombre);
        foreach (Producto::all() as $producto) {
            if ($this->normalizar($producto->prod_nombre) === $objetivo) {
                return $producto;
            }
        }

        return null;
    }

    private function crearKekes(): void
    {
        $baseVainilla = [
            ['harina', 3800],
            ['leche_polvo', 120],
            ['polvo_hornear', 200],
            ['azucar', 3450],
            ['sal', 30],
            ['goma', 18],
            ['huevo', 2200],
            ['aceite', 1300],
            ['agua', 2600],
            ['mantequilla', 400],
            ['esencia_mantequilla', 10],
            ['esencia_leche', 10],
            ['esencia_vainilla', 20],
        ];

        $baseNaranja = [
            ['harina', 3800],
            ['leche_polvo', 120],
            ['polvo_hornear', 200],
            ['azucar', 3450],
            ['sal', 30],
            ['goma', 18],
            ['huevo', 2200],
            ['aceite', 1300],
            ['agua', 2600],
            ['mantequilla', 400],
            ['esencia_mantequilla', 30],
            ['esencia_naranja', 30],
        ];

        $basePina = array_merge($baseVainilla, [
            ['azucar', 3000],
            ['agua', 1000],
            ['limon', 10],
            ['pina', 2],
        ]);

        $this->crearRecetaKeke('KEKE VAINILLA', 'KK Vainilla (10 moldes)', $baseVainilla, 'Fórmula del Excel de producción: KK Vainilla, Castaña y Marmoleado.');
        $this->crearRecetaKeke('KEKE CASTAÑAS', 'KK Castaña (10 moldes)', $baseVainilla, 'Base vainilla del Excel; pendiente agregar adicionales de castaña.');
        $this->crearRecetaKeke('KEKE MARMOLEADO', 'KK Marmoleado (10 moldes)', $baseVainilla, 'Base vainilla del Excel; pendiente agregar adicionales de marmoleado (cocoa/chocolate).');
        $this->crearRecetaKeke('KEKE NARANJA', 'KK Naranja (10 moldes)', $baseNaranja, 'Fórmula del Excel de producción: KK Naranja (10 moldes).');
        $this->crearRecetaKeke('KEKE PIÑA', 'KK Piña + miel de piña (10 moldes)', $basePina, 'Fórmula del Excel: KK Piña con miel de piña (azúcar, agua, limón y piña), 10 moldes.');
        $this->crearRecetaKeke('KEKE CHOCOLATE', 'KK Chocolate (10 moldes)', [
            ['base_chocolate', 7815],
        ], 'Fórmula del Excel "KK y Base Chocolate": mezcla seca. Agregar huevo/agua/aceite según el proceso de producción.');
    }

    private function crearRecetaKeke(string $productoNombre, string $recetaNombre, array $detalles, string $descripcion): void
    {
        $producto = $this->productoPorNombre($productoNombre);
        if (! $producto) {
            return;
        }

        $unidad = $this->unidadPrincipal($producto);

        $this->upsertReceta(
            $producto,
            $recetaNombre,
            10,
            $unidad,
            $descripcion.' [Excel producción]',
            $detalles
        );
    }

    private function crearRecetasTortas(): void
    {
        $familias = [
            'chocoberry' => ['base' => 'chocolate', 'fillings' => [['crema_chocolate', 250], ['relleno_fresa', 200]]],
            'chocomenta' => ['base' => 'chocolate', 'fillings' => [['crema_menta', 300], ['crema_chocolate', 150]]],
            'chocolate' => ['base' => 'chocolate', 'fillings' => [['crema_chocolate', 350]]],
            'moka' => ['base' => 'chocolate', 'fillings' => [['crema_cafe', 300], ['crema_chocolate', 100]]],
            'selva mixta' => ['base' => 'chocolate', 'fillings' => [['crema_chantilly', 200], ['relleno_fresa', 130], ['relleno_guanabana', 130]]],
            'selva negra de fresa' => ['base' => 'chocolate', 'fillings' => [['crema_chantilly', 250], ['relleno_fresa', 250]]],
            'selva negra guanabana' => ['base' => 'chocolate', 'fillings' => [['crema_chantilly', 250], ['relleno_guanabana', 250]]],
            'sublime' => ['base' => 'vanilla', 'fillings' => [['manjar', 250], ['crema_chantilly', 200]]],
            'tentacion de lucuma' => ['base' => 'vanilla', 'fillings' => [['relleno_lucuma', 250], ['crema_chantilly', 200]]],
            'torta helada' => ['base' => 'vanilla', 'fillings' => [['crema_chantilly', 250], ['relleno_fresa', 250]]],
            'torta oreo' => ['base' => 'chocolate', 'fillings' => [['crema_oreo', 300], ['crema_chantilly', 150]]],
            'tres leches cafe' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['crema_cafe', 150]]],
            'tres leches chocolate' => ['base' => 'chocolate', 'fillings' => [['mezcla_tres_leches', 300], ['crema_chocolate', 150]]],
            'tres leches coco' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['crema_coco', 150]]],
            'tres leches fresa' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['relleno_fresa', 150]]],
            'tres leches lucuma' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['relleno_lucuma', 150]]],
            'tres leches maracuya' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['relleno_maracuya', 150]]],
            'tres leches vainilla' => ['base' => 'vanilla', 'fillings' => [['mezcla_tres_leches', 300], ['crema_chantilly', 150]]],
            'keke de vainilla' => ['base' => 'vanilla', 'fillings' => []],
        ];

        $claves = array_keys($familias);
        usort($claves, fn ($a, $b) => strlen($b) <=> strlen($a));

        $pesos = [
            'vanilla' => ['14' => 300, '18' => 450, '22' => 650, '26' => 850, '32x24' => 1500],
            'chocolate' => ['14' => 400, '18' => 550, '22' => 850, '26' => 1150, '32x24' => 2100],
        ];
        $ref = ['vanilla' => 450, 'chocolate' => 550];

        $productos = Producto::where('prod_categoria_id', $this->catTortas)
            ->where('prod_es_insumo', 0)
            ->whereHas('unidades')
            ->orderBy('prod_id')
            ->get();

        foreach ($productos as $producto) {
            $nombreNorm = $this->normalizar($producto->prod_nombre);

            $familiaKey = null;
            foreach ($claves as $clave) {
                if (str_contains($nombreNorm, $clave)) {
                    $familiaKey = $clave;
                    break;
                }
            }
            if (! $familiaKey) {
                continue;
            }

            $size = null;
            if (str_contains($nombreNorm, '32x24')) {
                $size = '32x24';
            } elseif (preg_match('/[Øø]\s*(\d{1,2})/u', $producto->prod_nombre, $m)) {
                $size = (string) (int) $m[1];
            }
            if (! $size) {
                continue;
            }

            $familia = $familias[$familiaKey];
            $baseTipo = $familia['base'];
            if (! isset($pesos[$baseTipo][$size])) {
                continue;
            }

            $gramosBase = $pesos[$baseTipo][$size];
            $factorEscala = $gramosBase / $ref[$baseTipo];

            $detalles = [
                [$baseTipo === 'vanilla' ? 'base_biscochuelo' : 'base_chocolate', $gramosBase],
            ];

            foreach ($familia['fillings'] as [$fillKey, $cantidad18]) {
                $detalles[] = [$fillKey, round($cantidad18 * $factorEscala, 1)];
            }

            $unidad = $this->unidadPrincipal($producto);

            $descripcion = 'Generada desde catálogo/Excel de producción. Base '.($baseTipo === 'vanilla' ? 'bizcochuelo' : 'chocolate').' '.$gramosBase.' g';
            if (count($familia['fillings']) > 0) {
                $descripcion .= ' + rellenos/cremas estándar.';
            } else {
                $descripcion .= ' (solo bizcocho).';
            }
            $descripcion .= ' Ajustar según receta real.';

            $this->upsertReceta(
                $producto,
                'Receta '.$producto->prod_nombre,
                1,
                $unidad,
                $descripcion,
                $detalles
            );
        }
    }
}
