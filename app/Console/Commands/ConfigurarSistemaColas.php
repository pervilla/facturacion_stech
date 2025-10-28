<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ConfigurarSistemaColas extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sunat:configurar-colas';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Configura el sistema de colas para el reenvío automático de comprobantes a SUNAT';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Configurando sistema de colas para SUNAT...');

        // Verificar si la tabla jobs existe
        if (!$this->tablaJobsExiste()) {
            $this->info('📋 Ejecutando migración para crear tabla de jobs...');
            try {
                Artisan::call('migrate', ['--force' => true]);
                $this->info('✅ Migración ejecutada correctamente');
            } catch (\Exception $e) {
                $this->error('❌ Error al ejecutar migración: ' . $e->getMessage());
                return 1;
            }
        } else {
            $this->info('✅ Tabla de jobs ya existe');
        }

        // Verificar configuración de queue
        $this->verificarConfiguracionQueue();

        // Mostrar instrucciones
        $this->mostrarInstrucciones();

        $this->info('🎉 Configuración completada exitosamente!');
        return 0;
    }

    private function tablaJobsExiste(): bool
    {
        try {
            return DB::getSchemaBuilder()->hasTable('jobs');
        } catch (\Exception $e) {
            return false;
        }
    }

    private function verificarConfiguracionQueue()
    {
        $this->info('🔧 Verificando configuración de colas...');

        $queueConnection = config('queue.default');
        $this->line("Conexión de cola actual: {$queueConnection}");

        if ($queueConnection === 'sync') {
            $this->warn('⚠️  La conexión de cola está configurada como "sync" (síncrona)');
            $this->warn('   Para el reenvío automático, se recomienda usar "database" o "redis"');
            $this->line('');
            $this->line('Para cambiar a base de datos, actualiza tu archivo .env:');
            $this->line('QUEUE_CONNECTION=database');
        } else {
            $this->info('✅ Configuración de cola apropiada para reenvío automático');
        }
    }

    private function mostrarInstrucciones()
    {
        $this->line('');
        $this->info('📖 INSTRUCCIONES DE USO:');
        $this->line('');
        
        $this->line('1. 🔄 Para procesar comprobantes pendientes manualmente:');
        $this->line('   php artisan sunat:procesar-pendientes');
        $this->line('');
        
        $this->line('2. 🏃 Para ejecutar el worker de colas (procesar jobs automáticamente):');
        $this->line('   php artisan queue:work --queue=sunat,default');
        $this->line('');
        
        $this->line('3. 📊 Para monitorear las colas:');
        $this->line('   php artisan queue:monitor');
        $this->line('');
        
        $this->line('4. 🔍 Para ver jobs fallidos:');
        $this->line('   php artisan queue:failed');
        $this->line('');
        
        $this->line('5. 🔄 Para reintentar jobs fallidos:');
        $this->line('   php artisan queue:retry all');
        $this->line('');
        
        $this->info('💡 RECOMENDACIONES:');
        $this->line('');
        
        $this->line('• Ejecuta el worker de colas como servicio en producción');
        $this->line('• Configura un cron job para procesar pendientes cada hora:');
        $this->line('  0 * * * * cd /path/to/project && php artisan sunat:procesar-pendientes');
        $this->line('');
        
        $this->line('• Para cambiar a cola de base de datos, actualiza .env:');
        $this->line('  QUEUE_CONNECTION=database');
        $this->line('');
        
        $this->info('🎯 FUNCIONAMIENTO:');
        $this->line('');
        $this->line('• Cuando SUNAT no esté disponible, los comprobantes se encolarán automáticamente');
        $this->line('• El sistema reintentará el envío con delays incrementales: 1min, 5min, 15min, 30min, 1h');
        $this->line('• Después de 5 intentos fallidos, el job se marcará como fallido');
        $this->line('• Los logs registrarán todos los intentos y errores');
    }
}
