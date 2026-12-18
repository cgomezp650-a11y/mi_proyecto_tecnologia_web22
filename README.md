# Sistema Inventario de Ventas Mi Roca

Inventario PEPS para una tienda de televisores.

Sistema web de control de inventarios con valuación **PEPS (FIFO)**, Kardex y trazabilidad por lotes.
Base de datos `inventario_peps` según la *Guía de Base de Datos* (10 tablas, ENUM, CHECK, UNIQUE e índices).

**Stack (según el Marco Teórico):** PHP 8.3 · Laravel 13 · MySQL/MariaDB (utf8mb4) · Filament 4 (Tailwind, Alpine, Livewire).

```
backend/    Laravel + Filament: modelos, migraciones, lógica PEPS (app/Services/InventarioService.php), panel /admin, tests
frontend/   Vistas Blade (portada) y recursos estáticos (CSS, logo) que el backend sirve
backend/database/sql/inventario_peps.sql   Script SQL original de la guía
```

## Puesta en marcha
Requisitos: PHP ≥ 8.3 con extensiones **intl**, bcmath, pdo_mysql; Composer; MySQL/MariaDB.

```bash
cd backend
composer install
cp .env.example .env && php artisan key:generate   # ajuste DB_USERNAME / DB_PASSWORD
# cree la BD vacía (o importe database/sql/inventario_peps.sql en su lugar y omita migrate):
mysql -u root -p -e "CREATE DATABASE inventario_peps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed
php artisan serve        # http://127.0.0.1:8000  ·  panel: /admin
php artisan test
```

Usuarios iniciales (cámbielos): `admin / admin123` (ADMINISTRADOR) y `almacen / almacen123` (ALMACENERO).

## Cómo funciona PEPS
- Cada fila de `detalle_compras` es un **lote**. Saldo del lote = cantidad − consumos en ventas `REGISTRADA`.
- Las ventas **no piden precio**: cada unidad se valora al costo del lote que consume (PEPS).
- Una venta consume los lotes con saldo ordenados por `fecha_compra ASC`, guardando cada consumo y su `subtotal_costo` en `detalle_venta_peps`.
- Toda compra/venta/anulación corre en una transacción y escribe el Kardex (`movimientos_inventario`).
- **Anular venta:** sus consumos dejan de contar (los lotes recuperan saldo) y se registra una `DEVOLUCION`. **Anular compra:** solo si ningún lote fue vendido; registra `AJUSTE_SALIDA`. El historial nunca se borra.
- Roles: ADMINISTRADOR (todo) · ALMACENERO (compras, ventas, proveedores, clientes, consultas; sin usuarios, sin editar productos, sin anular).

## Notas
- Los ajustes manuales de inventario (AJUSTE_ENTRADA/SALIDA por conteo físico) aún no tienen pantalla; hoy los ajustes se generan al anular.
- Moneda mostrada como `Bs`; zona horaria `America/La_Paz` (cambie `APP_TIMEZONE` si corresponde).
