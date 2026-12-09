<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('detalle_ventas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->integer('cantidad');
            $table->enum('tipo_afectacion_igv', ['gravado', 'exonerado', 'inafecto'])->default('gravado');
            $table->string('unidad_medida', 3)->default('NIU');
            $table->decimal('porcentaje_igv', 5, 2)->default(18);
            $table->decimal('valor_unitario', 12, 6);
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('valor_venta', 12, 2);
            $table->decimal('igv', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            $table->index('venta_id');
            $table->index('producto_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_ventas');
    }
};
