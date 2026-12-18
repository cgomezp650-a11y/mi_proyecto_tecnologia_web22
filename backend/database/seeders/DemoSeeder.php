<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use App\Models\Venta;
use App\Services\InventarioService;
use Illuminate\Database\Seeder;

/**
 * Datos de prueba (compras/ventas con varios lotes, un stock bajo, un agotado y dos anulaciones).
 * Uso: php artisan db:seed --class=DemoSeeder   (solo si no hay compras registradas)
 */
class DemoSeeder extends Seeder
{
    public function run(InventarioService $svc): void
    {
        $this->call(DatabaseSeeder::class);

        if (Compra::exists()) {
            $this->command?->warn('Ya hay compras: no se cargan datos de prueba (use migrate:fresh --seed para reiniciar).');

            return;
        }

        $admin = Usuario::where('usuario', 'admin')->value('id_usuario');
        $alm = Usuario::where('usuario', 'almacen')->value('id_usuario');

        $prov = [
            'a' => Proveedor::where('nit', '1020304050')->value('id_proveedor'),
            'b' => Proveedor::firstOrCreate(['nit' => '1020304051'], ['razon_social' => 'Importadora Andina de Electrónica', 'telefono' => '70000002'])->id_proveedor,
            'c' => Proveedor::firstOrCreate(['nit' => '1020304052'], ['razon_social' => 'TechVision Bolivia S.R.L.', 'telefono' => '70000003'])->id_proveedor,
            'd' => Proveedor::firstOrCreate(['nit' => '1020304053'], ['razon_social' => 'Global Display Import', 'telefono' => '70000004'])->id_proveedor,
        ];
        $cli = [];
        foreach (['Comercial Norte S.A.', 'Hotel Los Pinos', 'María Fernández', 'Juan Pérez', 'Electro Hogar Ltda.', 'Colegio San Andrés'] as $i => $n) {
            $cli[] = Cliente::firstOrCreate(['documento' => (string) (4000100 + $i)], ['nombre' => $n, 'telefono' => '7100000' . $i])->id_cliente;
        }

        // [codigo, nombre, stock_minimo]
        foreach ([['TV-LED-32', null, 5], ['TV-LED-43', null, 5], ['TV-SMART-55', null, 3], ['TV-OLED-65', null, 2],
            ['SOP-PARED', 'Soporte de pared para TV', 5], ['BARRA-21', 'Barra de sonido 2.1', 5], ['HDMI-2M', 'Cable HDMI 2 m', 10]] as [$c, $n, $min]) {
            Producto::updateOrCreate(['codigo' => $c], array_filter(['nombre' => $n, 'unidad_medida' => 'Unidad', 'stock_minimo' => $min], fn ($v) => $v !== null));
        }
        $p = Producto::pluck('id_producto', 'codigo');

        // Eventos en orden cronológico: [fecha, 'C'|'V', parte, usuario, doc, items[codigo, cant, costo|precio]]
        $eventos = [
            ['2026-11-05 09:00', 'C', 'a', $admin, 'OC-0401', [['TV-LED-32', 20, 780], ['TV-LED-43', 15, 1250], ['TV-SMART-55', 8, 2400]]],
            ['2026-11-12 11:30', 'V', 0, $alm, 'FV-1080', [['TV-LED-32', 8, 1050], ['TV-LED-43', 5, 1600]]],
            ['2026-11-20 10:00', 'C', 'b', $admin, 'OC-0402', [['TV-LED-32', 15, 810], ['TV-OLED-65', 4, 6800], ['SOP-PARED', 30, 90]]],
            ['2026-11-25 16:15', 'V', 1, $alm, 'FV-1084', [['TV-LED-32', 14, 1080]]],
            ['2026-12-02 12:00', 'V', 2, $admin, 'FV-1089', [['TV-SMART-55', 6, 3000], ['SOP-PARED', 10, 150]]],
            ['2026-12-03 09:30', 'C', 'c', $admin, 'OC-0410', [['TV-LED-43', 10, 1300], ['TV-SMART-55', 6, 2500], ['BARRA-21', 12, 450]]],
            ['2026-12-06 15:00', 'V', 3, $alm, 'FV-1092', [['TV-LED-43', 12, 1650]]],
            ['2026-12-08 10:45', 'V', 4, $admin, 'FV-1095', [['TV-OLED-65', 3, 8200]]],
            ['2026-12-10 09:00', 'C', 'd', $alm, 'OC-0412', [['TV-LED-32', 10, 830], ['TV-SMART-55', 4, 2550], ['HDMI-2M', 40, 15]]],
            ['2026-12-12 17:20', 'V', 5, $alm, 'FV-1101', [['TV-LED-32', 20, 1100]]],
            ['2026-12-14 11:10', 'V', 0, $admin, 'FV-1104', [['TV-SMART-55', 7, 3050]]],
            ['2026-12-15 08:50', 'C', 'b', $admin, 'OC-0418', [['TV-OLED-65', 2, 7000], ['BARRA-21', 6, 470]]],
            ['2026-12-16 14:00', 'V', 3, $alm, 'FV-1110', [['BARRA-21', 14, 660], ['HDMI-2M', 40, 35]]],
            ['2026-12-16 15:30', 'C', 'a', $admin, 'OC-0420', [['SOP-PARED', 5, 95]]],        // se anulará
            ['2026-12-17 10:00', 'V', 1, $alm, 'FV-1112', [['TV-LED-43', 1, 1650]]],          // se anulará
        ];

        $ultCompra = $ultVenta = null;
        foreach ($eventos as [$fecha, $tipo, $parte, $user, $doc, $items]) {
            if ($tipo === 'C') {
                $ultCompra = $svc->registrarCompra([
                    'id_proveedor' => $prov[$parte], 'fecha_compra' => $fecha, 'numero_documento' => $doc,
                    'items' => array_map(fn ($i) => ['id_producto' => $p[$i[0]], 'cantidad' => $i[1], 'costo_unitario' => $i[2]], $items),
                ], $user);
            } else {
                $ultVenta = $svc->registrarVenta([
                    'id_cliente' => $cli[$parte], 'fecha_venta' => $fecha, 'numero_documento' => $doc,
                    'items' => array_map(fn ($i) => ['id_producto' => $p[$i[0]], 'cantidad' => $i[1], 'precio_unitario' => $i[2]], $items),
                ], $user);
            }
        }

        $svc->anularCompra(Compra::where('numero_documento', 'OC-0420')->first(), $admin);
        $svc->anularVenta(Venta::where('numero_documento', 'FV-1112')->first(), $admin);
    }
}
