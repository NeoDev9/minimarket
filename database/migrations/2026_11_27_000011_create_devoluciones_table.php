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
        Schema::create('devoluciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $table->foreignId('venta_id')->constrained('ventas')->restrictOnDelete();
            $table->foreignId('registrado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero_devolucion');
            $table->date('fecha_devolucion');
            $table->string('estado', 20)->default('confirmed');
            $table->string('estado_sunat', 20)->default('pending');
            $table->string('tipo_nota_credito', 2);
            $table->string('serie', 10);
            $table->unsignedBigInteger('numero');
            $table->string('numero_comprobante');
            $table->string('moneda', 3)->default('PEN');
            $table->decimal('tipo_cambio', 12, 6)->nullable();
            $table->decimal('op_gravadas', 12, 2)->default(0);
            $table->decimal('op_exoneradas', 12, 2)->default(0);
            $table->decimal('op_inafectas', 12, 2)->default(0);
            $table->decimal('total_descuentos', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('igv', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0);
            $table->string('motivo');
            $table->string('metodo_reembolso', 20);
            $table->string('estado_reembolso', 20)->default('pending');
            $table->timestamp('reembolso_confirmado_en')->nullable();
            $table->foreignId('reembolso_confirmado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referencia_reembolso')->nullable();
            $table->text('notas')->nullable();
            $table->string('codigo_sunat', 20)->nullable();
            $table->text('descripcion_sunat')->nullable();
            $table->string('hash_sunat')->nullable();
            $table->text('pdf_url')->nullable();
            $table->text('xml_url')->nullable();
            $table->text('cdr_url')->nullable();
            $table->timestamp('emitido_en')->nullable();
            $table->json('respuesta_sunat')->nullable();
            $table->timestamp('anulado_en')->nullable();
            $table->foreignId('anulado_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('motivo_anulacion')->nullable();
            $table->timestamps();

            $table->unique(['tienda_id', 'numero_devolucion']);
            $table->unique(['tienda_id', 'serie', 'numero']);
            $table->unique(['tienda_id', 'numero_comprobante']);
            $table->index('venta_id');
            $table->index('fecha_devolucion');
            $table->index(['tienda_id', 'estado']);
            $table->index(['tienda_id', 'estado_sunat']);
        });

        Schema::create('detalle_devoluciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('devolucion_id')->constrained('devoluciones')->restrictOnDelete();
            $table->foreignId('detalle_venta_id')->constrained('detalle_ventas')->restrictOnDelete();
            $table->foreignId('producto_id')->constrained('productos')->restrictOnDelete();
            $table->integer('cantidad');
            $table->enum('destino_inventario', ['stock', 'merma'])->default('stock');
            $table->enum('tipo_afectacion_igv', ['gravado', 'exonerado', 'inafecto']);
            $table->string('unidad_medida', 3)->default('NIU');
            $table->decimal('porcentaje_igv', 5, 2)->default(18);
            $table->decimal('valor_unitario', 12, 6);
            $table->decimal('precio_unitario', 12, 2);
            $table->decimal('valor_venta', 12, 2);
            $table->decimal('igv', 12, 2)->default(0);
            $table->decimal('descuento', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamps();

            $table->index('devolucion_id');
            $table->index('detalle_venta_id');
            $table->index('producto_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('detalle_devoluciones');
        Schema::dropIfExists('devoluciones');
    }
};
