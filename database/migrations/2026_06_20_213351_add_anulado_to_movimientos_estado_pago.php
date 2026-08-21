<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE movimientos_financieros MODIFY estado_pago ENUM('pendiente','pagado','parcial','vencido','anulado') NOT NULL DEFAULT 'pendiente'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE movimientos_financieros MODIFY estado_pago ENUM('pendiente','pagado','parcial','vencido') NOT NULL DEFAULT 'pendiente'");
    }
};
