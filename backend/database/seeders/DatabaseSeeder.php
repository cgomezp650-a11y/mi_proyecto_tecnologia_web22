<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Contraseñas iniciales: cámbielas en producción.
        Usuario::firstOrCreate(['usuario' => 'admin'], [
            'nombre' => 'Administrador', 'password' => 'admin123', 'rol' => 'ADMINISTRADOR', 'estado' => true,
        ]);
        Usuario::firstOrCreate(['usuario' => 'almacen'], [
            'nombre' => 'Almacenero', 'password' => 'almacen123', 'rol' => 'ALMACENERO', 'estado' => true,
        ]);

        Proveedor::firstOrCreate(['nit' => '1020304050'], [
            'razon_social' => 'Distribuidora de Electrónica S.R.L.', 'telefono' => '70000001', 'correo' => 'ventas@distelectro.test',
        ]);
        Cliente::firstOrCreate(['documento' => '0'], ['nombre' => 'Cliente Mostrador (S/N)']);

        foreach ([
            ['TV-LED-32', 'Televisor LED 32" HD', 5],
            ['TV-LED-43', 'Televisor LED 43" Full HD', 5],
            ['TV-SMART-55', 'Smart TV 55" 4K UHD', 3],
            ['TV-OLED-65', 'Smart TV OLED 65" 4K', 2],
        ] as [$codigo, $nombre, $min]) {
            Producto::firstOrCreate(['codigo' => $codigo], [
                'nombre' => $nombre, 'unidad_medida' => 'Unidad', 'stock_minimo' => $min,
            ]);
        }
    }
}
