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
        Schema::table('sesiones_caja', function (Blueprint $table) {
            $table->boolean('activa')->nullable()->after('estado');
        });

        DB::table('sesiones_caja')
            ->where('estado', 'abierta')
            ->update(['activa' => true]);

        Schema::table('sesiones_caja', function (Blueprint $table) {
            $table->unique(
                ['tienda_id', 'abierta_por_id', 'activa'],
                'sesiones_caja_usuario_activa_unique',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sesiones_caja', function (Blueprint $table) {
            $table->dropUnique('sesiones_caja_usuario_activa_unique');
            $table->dropColumn('activa');
        });
    }
};
