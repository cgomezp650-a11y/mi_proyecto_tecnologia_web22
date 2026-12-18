<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Services\InventarioService;
use Illuminate\Database\Seeder;

/**
 * Carga el inventario inicial desde database/data/inventario_televisores.json
 * (origen: "Inventario Televisores.xlsx"). Cada modelo ingresa como un lote PEPS
 * con su stock y costo unitario. Uso: php artisan db:seed --class=InventarioTelevisoresSeeder
 */
class InventarioTelevisoresSeeder extends Seeder
{
    public function run(InventarioService $svc): void
    {
        $admin = Usuario::firstOrCreate(['usuario' => 'admin'], [
            'nombre' => 'Administrador', 'password' => 'admin123', 'rol' => 'ADMINISTRADOR', 'estado' => true,
        ]);
        Usuario::firstOrCreate(['usuario' => 'almacen'], [
            'nombre' => 'Almacenero', 'password' => 'almacen123', 'rol' => 'ALMACENERO', 'estado' => true,
        ]);
        Cliente::firstOrCreate(['documento' => '0'], ['nombre' => 'Cliente Mostrador (S/N)']);
        $prov = Proveedor::firstOrCreate(['nit' => '0'], ['razon_social' => 'Inventario inicial']);

        if (Compra::where('numero_documento', 'INV-INICIAL')->exists()) {
            $this->command?->warn('El inventario inicial ya fue cargado.');

            return;
        }

        $items = [];
        foreach (json_decode(file_get_contents(database_path('data/inventario_televisores.json')), true) as $t) {
            $producto = Producto::updateOrCreate(['codigo' => $t['codigo']], [
                'nombre' => "{$t['marca']} {$t['modelo']} {$t['pulgadas']}\"",
                'descripcion' => "{$t['marca']} {$t['modelo']} · {$t['pulgadas']}\" · {$t['panel']} · {$t['resolucion']} · {$t['hz']} Hz · {$t['so']} · {$t['anio']} · Gama {$t['gama']} · Precio de referencia Bs {$t['precio_venta']}",
                'unidad_medida' => 'Unidad',
                'stock_minimo' => $t['stock_minimo'],
                'estado' => true,
            ]);
            $items[] = ['id_producto' => $producto->id_producto, 'cantidad' => $t['stock'], 'costo_unitario' => $t['costo']];
        }

        $svc->registrarCompra([
            'id_proveedor' => $prov->id_proveedor,
            'fecha_compra' => '2026-12-01 08:00:00',
            'numero_documento' => 'INV-INICIAL',
            'items' => $items,
        ], $admin->id_usuario);
    }
}
