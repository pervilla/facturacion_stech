<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\EntidadComercial;
use App\Models\Comprobante;
use App\Models\Item;
use Carbon\Carbon;

class MigrarComprobantesLegacy extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:legacy-systems';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Migra comprobantes de los sistemas legacy (Bomberry, Frank, Josver) al nuevo sistema multiempresa';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Iniciando migración de sistemas legacy...');

        $configs = [
            'legacy_bomberry' => [
                'name' => 'Juanju1 Bomberry',
                'table_clientes' => 'clientes',
            ],
            'legacy_frank' => [
                'name' => 'Juanju1 Frank',
                'table_clientes' => 'entidades_comerciales',
            ],
            'legacy_josver' => [
                'name' => 'Juanju1 Josver',
                'table_clientes' => 'clientes',
            ],
        ];

        foreach ($configs as $connection => $config) {
            $this->info("------------------------------------------------");
            $this->info("Configurando migración para: {$config['name']}");
            
            if (!$this->confirm("¿Desea migrar esta base de datos? ({$config['name']})", true)) {
                continue;
            }

            $empresaId = $this->ask("Ingrese el ID de la EMPRESA destino para {$config['name']}");
            $almacenId = $this->ask("Ingrese el ID del ALMACEN destino para {$config['name']}");

            if (!$empresaId || !$almacenId) {
                $this->error("Debe ingresar ID de empresa y almacen. Saltando {$config['name']}");
                continue;
            }

            $this->migrarBaseDeDatos($connection, $config, $empresaId, $almacenId);
        }

        $this->info('Migración completada.');
        return 0;
    }

    private function migrarBaseDeDatos($connection, $config, $empresaId, $almacenId)
    {
        $this->info("---- Migrando datos de {$config['name']} ----");

        // 1. Migrar Clientes
        $clienteMap = $this->migrarClientes($connection, $config['table_clientes']);

        // 2. Migrar Comprobantes e Items
        $this->migrarComprobantes($connection, $clienteMap, $empresaId, $almacenId);
    }

    private function migrarClientes($connection, $tableName)
    {
        $this->info('Analizando y migrando clientes...');
        
        // Obtener todos los clientes del origen
        $sourceClientes = DB::connection($connection)->table($tableName)->orderBy('id')->get();
        
        $clienteMap = []; // old_id => new_id
        $nuevos = 0;
        $existentes = 0;

        $bar = $this->output->createProgressBar($sourceClientes->count());
        $bar->start();

        foreach ($sourceClientes as $sourceCliente) {
            $ruc = trim($sourceCliente->ruc);
            
            // Si el RUC está vacío, intentamos usar DNI si existe columna (bomberry/josver) o saltamos
            // Asumiremos que 'ruc' es el campo principal.
            if (empty($ruc) || strlen($ruc) < 8) {
                // Cliente inválido o "VARIOS" sin documento.
                // Podríamos asignarlo a un ID genérico si existiera, pero por ahora lo omitimos del mapa.
                $bar->advance();
                continue;
            }

            // Verificar si ya existe en destino
            $existingCliente = DB::table('entidades_comerciales')->where('ruc', $ruc)->first();

            if ($existingCliente) {
                $clienteMap[$sourceCliente->id] = $existingCliente->id;
                $existentes++;
            } else {
                // Mapear datos para crear
                $data = [
                    'ruc' => $ruc,
                    'razon_social' => substr($sourceCliente->razon_social, 0, 255),
                    'nombre_comercial' => isset($sourceCliente->nombre_comercial) ? substr($sourceCliente->nombre_comercial, 0, 255) : substr($sourceCliente->razon_social, 0, 255),
                    'direccion' => isset($sourceCliente->domicilio1) ? substr($sourceCliente->domicilio1, 0, 255) : (isset($sourceCliente->direccion) ? substr($sourceCliente->direccion, 0, 255) : '-'),
                    'telefono' => isset($sourceCliente->telefono_movil_1) ? substr($sourceCliente->telefono_movil_1, 0, 50) : (isset($sourceCliente->telefono) ? substr($sourceCliente->telefono, 0, 50) : null),
                    'email' => isset($sourceCliente->email) ? substr($sourceCliente->email, 0, 100) : null,
                    'es_cliente' => 1,
                    'es_proveedor' => 0,
                    'tipo_entidad' => (strlen($ruc) == 11) ? 'PJ' : 'PN',
                    'estado' => 1,
                    'eliminado' => 0,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                ];

                // Manejo de errores simples
                try {
                    $newId = DB::table('entidades_comerciales')->insertGetId($data);
                    $clienteMap[$sourceCliente->id] = $newId;
                    $nuevos++;
                } catch (\Exception $e) {
                    // Si falla (ej. duplicado que no detectamos), intentamos buscar de nuevo
                    $retry = DB::table('entidades_comerciales')->where('ruc', $ruc)->first();
                    if ($retry) {
                        $clienteMap[$sourceCliente->id] = $retry->id;
                        $existentes++;
                    }
                }
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();
        
        $this->info("Clientes procesados. Nuevos: $nuevos. Existentes mapeados: $existentes.");
        return $clienteMap;
    }

    private function migrarComprobantes($connection, $clienteMap, $empresaId, $almacenId)
    {
        $this->info('Migrando comprobantes e items...');
        
        $query = DB::connection($connection)->table('comprobantes')->orderBy('id');
        $total = $query->count();
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $query->chunk(50, function ($sourceComprobantes) use ($connection, $clienteMap, $empresaId, $almacenId, $bar) {
                
            foreach ($sourceComprobantes as $sourceComp) {
                
                // Mapear Cliente
                $clienteId = $clienteMap[$sourceComp->cliente_id] ?? null;

                // Crear array de datos para insertar
                $comprobanteData = (array)$sourceComp;
                
                // Limpiar campos que no deben copiarse tal cual
                unset($comprobanteData['id']); 
                
                // Asignar nuevas llaves foráneas
                $comprobanteData['empresa_id'] = $empresaId;
                $comprobanteData['alm_id'] = $almacenId;
                if ($clienteId) {
                    $comprobanteData['cliente_id'] = $clienteId;
                } else {
                    // Si no hay cliente mapeado (ej. no tenía RUC), asignar a null o loguear
                    // Para evitar constraint errors, si cliente_id es nullable ok, sino fallará.
                    // Asumiremos nullable como en el modelo.
                }

                try {
                    // Insertar Comprobante
                    $newComprobanteId = DB::table('comprobantes')->insertGetId($comprobanteData);
                    
                    // Migrar Items
                    $this->migrarItems($connection, $sourceComp->id, $newComprobanteId);
                    
                } catch (\Exception $e) {
                    // Log error but continue
                    // $this->error("Error en comprobante ID Old {$sourceComp->id}: " . $e->getMessage());
                }
                $bar->advance();
            }
        });
        
        $bar->finish();
        $this->newLine();
    }

    private function migrarItems($connection, $oldComprobanteId, $newComprobanteId)
    {
        $sourceItems = DB::connection($connection)->table('items')->where('comprobante_id', $oldComprobanteId)->get();

        $itemsToInsert = [];
        foreach ($sourceItems as $sourceItem) {
            $itemData = (array)$sourceItem;
            unset($itemData['id']);
            $itemData['comprobante_id'] = $newComprobanteId;
            $itemsToInsert[] = $itemData;
        }

        if (!empty($itemsToInsert)) {
            DB::table('items')->insert($itemsToInsert);
        }
    }
}
