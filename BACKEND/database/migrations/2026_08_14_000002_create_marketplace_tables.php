<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categorias')) {
            Schema::create('categorias', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 100)->unique();
                $table->text('descripcion')->nullable();
            });
        }

        if (! Schema::hasTable('productos')) {
            Schema::create('productos', function (Blueprint $table) {
                $table->id();
                $table->string('titulo', 150);
                $table->text('descripcion')->nullable();
                $table->decimal('precio', 10, 2);
                $table->unsignedInteger('stock')->default(0);
                $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
            });
        }
        if (! Schema::hasColumn('productos', 'imagen_url')) {
            Schema::table('productos', fn (Blueprint $table) => $table->string('imagen_url', 2048)->nullable());
        }
        if (! Schema::hasColumn('productos', 'activo')) {
            Schema::table('productos', fn (Blueprint $table) => $table->boolean('activo')->default(true)->index());
        }

        if (! Schema::hasTable('producto_categoria')) {
            Schema::create('producto_categoria', function (Blueprint $table) {
                $table->foreignId('producto_id')->constrained('productos')->cascadeOnDelete();
                $table->foreignId('categoria_id')->constrained('categorias')->restrictOnDelete();
                $table->primary(['producto_id', 'categoria_id']);
            });
        }

        if (! Schema::hasTable('pedidos')) {
            Schema::create('pedidos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('usuario_id')->constrained('usuarios')->restrictOnDelete();
                $table->decimal('total', 12, 2);
                $table->string('estado', 50)->default('Confirmado');
                $table->timestamp('fecha')->useCurrent();
            });
        }

        if (! Schema::hasTable('detalle_pedido')) {
            Schema::create('detalle_pedido', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
                $table->foreignId('producto_id')->nullable()->constrained('productos')->nullOnDelete();
                $table->string('nombre_producto', 150);
                $table->unsignedInteger('cantidad');
                $table->decimal('precio_unitario', 10, 2);
                $table->decimal('subtotal', 12, 2);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_pedido');
        // Las columnas añadidas se conservan para que un rollback no destruya datos históricos.
    }
};
