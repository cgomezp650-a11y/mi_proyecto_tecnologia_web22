<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Esquema inventario_peps (GUIA_BASE DE DATOS): 10 tablas, ENUM, CHECK, UNIQUE e índices.
 * Los CHECK se aplican solo en MySQL/MariaDB (en SQLite de pruebas se omiten).
 */
return new class extends Migration
{
    private function check(string $table, string $name, string $expr): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$name}` CHECK ({$expr})");
        }
    }

    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $t) {
            $t->increments('id_usuario');
            $t->string('nombre', 100);
            $t->string('usuario', 50)->unique();
            $t->string('password', 255);
            $t->enum('rol', ['ADMINISTRADOR', 'ALMACENERO']);
            $t->boolean('estado')->default(true);
            $t->timestamp('fecha_registro')->useCurrent();
            $t->string('remember_token', 100)->nullable();
        });

        Schema::create('proveedores', function (Blueprint $t) {
            $t->increments('id_proveedor');
            $t->string('razon_social', 150);
            $t->string('nit', 20)->nullable()->unique();
            $t->string('telefono', 20)->nullable();
            $t->string('direccion', 200)->nullable();
            $t->string('correo', 100)->nullable();
            $t->boolean('estado')->default(true);
        });

        Schema::create('clientes', function (Blueprint $t) {
            $t->increments('id_cliente');
            $t->string('nombre', 150);
            $t->string('documento', 20)->nullable()->unique();
            $t->string('telefono', 20)->nullable();
            $t->string('direccion', 200)->nullable();
            $t->string('correo', 100)->nullable();
        });

        Schema::create('productos', function (Blueprint $t) {
            $t->increments('id_producto');
            $t->string('codigo', 30)->unique();
            $t->string('nombre', 150);
            $t->text('descripcion')->nullable();
            $t->string('unidad_medida', 30);
            $t->decimal('stock_minimo', 12, 2)->default(0);
            $t->boolean('estado')->default(true);
        });

        Schema::create('compras', function (Blueprint $t) {
            $t->increments('id_compra');
            $t->unsignedInteger('id_proveedor');
            $t->unsignedInteger('id_usuario');
            $t->dateTime('fecha_compra');
            $t->string('numero_documento', 50)->nullable();
            $t->decimal('total', 12, 2)->default(0);
            $t->enum('estado', ['REGISTRADA', 'ANULADA'])->default('REGISTRADA');
            $t->foreign('id_proveedor')->references('id_proveedor')->on('proveedores');
            $t->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $t->index('fecha_compra', 'idx_compras_fecha');
        });

        Schema::create('detalle_compras', function (Blueprint $t) {
            $t->increments('id_detalle_compra');
            $t->unsignedInteger('id_compra');
            $t->unsignedInteger('id_producto');
            $t->decimal('cantidad', 12, 2);
            $t->decimal('costo_unitario', 12, 2);
            $t->decimal('subtotal', 12, 2);
            $t->foreign('id_compra')->references('id_compra')->on('compras');
            $t->foreign('id_producto')->references('id_producto')->on('productos');
            $t->index('id_producto', 'idx_detalle_compras_producto');
        });
        $this->check('detalle_compras', 'chk_dc_cantidad', 'cantidad > 0');
        $this->check('detalle_compras', 'chk_dc_costo', 'costo_unitario >= 0');

        Schema::create('ventas', function (Blueprint $t) {
            $t->increments('id_venta');
            $t->unsignedInteger('id_cliente');
            $t->unsignedInteger('id_usuario');
            $t->dateTime('fecha_venta');
            $t->string('numero_documento', 50)->nullable();
            $t->decimal('total', 12, 2)->default(0);
            $t->enum('estado', ['REGISTRADA', 'ANULADA'])->default('REGISTRADA');
            $t->foreign('id_cliente')->references('id_cliente')->on('clientes');
            $t->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $t->index('fecha_venta', 'idx_ventas_fecha');
        });

        Schema::create('detalle_ventas', function (Blueprint $t) {
            $t->increments('id_detalle_venta');
            $t->unsignedInteger('id_venta');
            $t->unsignedInteger('id_producto');
            $t->decimal('cantidad', 12, 2);
            $t->decimal('precio_unitario', 12, 2);
            $t->decimal('subtotal', 12, 2);
            $t->foreign('id_venta')->references('id_venta')->on('ventas');
            $t->foreign('id_producto')->references('id_producto')->on('productos');
            $t->index('id_producto', 'idx_detalle_ventas_producto');
        });
        $this->check('detalle_ventas', 'chk_dv_cantidad', 'cantidad > 0');
        $this->check('detalle_ventas', 'chk_dv_precio', 'precio_unitario >= 0');

        Schema::create('detalle_venta_peps', function (Blueprint $t) {
            $t->increments('id_consumo');
            $t->unsignedInteger('id_detalle_venta');
            $t->unsignedInteger('id_detalle_compra');
            $t->decimal('cantidad_consumida', 12, 2);
            $t->decimal('costo_unitario', 12, 2);
            $t->decimal('subtotal_costo', 12, 2);
            $t->foreign('id_detalle_venta')->references('id_detalle_venta')->on('detalle_ventas');
            $t->foreign('id_detalle_compra')->references('id_detalle_compra')->on('detalle_compras');
            $t->unique(['id_detalle_venta', 'id_detalle_compra']);
        });
        $this->check('detalle_venta_peps', 'chk_dvp_cantidad', 'cantidad_consumida > 0');
        $this->check('detalle_venta_peps', 'chk_dvp_costo', 'costo_unitario >= 0');

        Schema::create('movimientos_inventario', function (Blueprint $t) {
            $t->increments('id_movimiento');
            $t->unsignedInteger('id_producto');
            $t->unsignedInteger('id_usuario');
            $t->enum('tipo_movimiento', ['ENTRADA', 'SALIDA', 'AJUSTE_ENTRADA', 'AJUSTE_SALIDA', 'DEVOLUCION']);
            $t->dateTime('fecha_movimiento');
            $t->decimal('cantidad', 12, 2);
            $t->decimal('costo_unitario', 12, 2)->default(0);
            $t->string('observacion', 255)->nullable();
            $t->foreign('id_producto')->references('id_producto')->on('productos');
            $t->foreign('id_usuario')->references('id_usuario')->on('usuarios');
            $t->index(['id_producto', 'fecha_movimiento'], 'idx_movimientos_producto_fecha');
        });
        $this->check('movimientos_inventario', 'chk_mov_cantidad', 'cantidad > 0');
    }

    public function down(): void
    {
        foreach (['movimientos_inventario', 'detalle_venta_peps', 'detalle_ventas', 'ventas', 'detalle_compras', 'compras', 'productos', 'clientes', 'proveedores', 'usuarios'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
