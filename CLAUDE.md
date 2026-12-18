# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Inventory system for a TV store using **PEPS (FIFO)** valuation. Stack fixed by the course docs: PHP 8.3, Laravel 13, MySQL/MariaDB (`inventario_peps`, utf8mb4), Filament 4. UI text and domain names are in Spanish; keep that convention.

## Layout
- `backend/` — the whole Laravel app (models, migrations, PEPS logic, Filament panel at `/admin`, tests). Run all commands from here.
- `frontend/` — Blade views + static assets only. The backend serves them: `View::addLocation(base_path('../frontend/views'))` in `AppServiceProvider`, and `/frontend-assets/{file}` in `routes/web.php`. There is no JS build for it.
- `backend/database/sql/inventario_peps.sql` — the original DB guide script; the migration `2025_01_01_000000_create_inventario_peps_schema.php` mirrors it. Keep both in sync if the schema changes.

## Commands (from `backend/`)
```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # needs an existing empty MySQL db `inventario_peps`
php artisan db:seed --class=DemoSeeder   # datos de prueba (solo si no hay compras; migrate:fresh --seed --seeder=DemoSeeder para reiniciar)
php artisan db:seed --class=InventarioTelevisoresSeeder   # inventario real: 15 TV desde database/data/inventario_televisores.json (de un .xlsx), 1 lote c/u
php artisan serve                   # panel: /admin  (seed users: admin/admin123, almacen/almacen123)
php artisan test                    # SQLite in-memory (phpunit.xml)
php artisan test --filter=test_consume_lotes_mas_antiguos_primero_y_calcula_costo
php artisan test tests/Feature/PepsTest.php
```
`ext-intl` is required by Filament but missing from the XAMPP PHP; Filament was installed with `--ignore-platform-req=ext-intl`. Without it, Filament table/view rendering fails, so render assertions in `PanelTest` are skipped (marked incomplete) and `tests/TestCase.php` shims `IntlChar`. Money columns use `number_format` rather than `->money()` for the same reason.

## Architecture
- **All inventory business logic lives in `app/Services/InventarioService.php`** (`registrarCompra`, `registrarVenta`, `anularCompra`, `anularVenta`). Filament pages (`Create*` `handleRecordCreation`, the `anular` action) just call it and turn `InventarioException` into notifications (`Halt`). Each operation is one DB transaction and also writes the Kardex (`movimientos_inventario`) — never write stock-affecting rows elsewhere.
- **No stock column exists.** A lot = one `detalle_compras` row; its balance is computed by `InventarioService::saldoLoteSql()` = quantity − `detalle_venta_peps` consumption from `REGISTRADA` sales, counting only lots of `REGISTRADA` purchases. Product stock, the low-stock scope (`Producto::bajoStockMinimo`), the Lotes report and anulations all rely on this expression (the Lotes resource rewrites its `dc.` alias to the table name).
- **Anulaciones never delete.** Anulling a sale flips `estado`, which frees the lots automatically, and logs a `DEVOLUCION`. Anulling a purchase is refused if any of its lots was sold; logs `AJUSTE_SALIDA`.
- **Auth uses the Spanish schema**, not Laravel's `users`: model `Usuario` (`usuarios`, pk `id_usuario`, login field `usuario`, roles `ADMINISTRADOR`/`ALMACENERO`), registered in `config/auth.php`; custom `App\Filament\Auth\Login` logs in by `usuario` and only active users. Role gating: trait `Filament\Concerns\SoloAdministrador` (create/edit admin-only, no deletes — use `estado`); `UsuarioResource` is admin-only; anular is admin-only.
- All models set `$timestamps = false` and custom primary keys/table names (`proveedores`, `detalle_venta_peps`, …); CHECK constraints are added only on MySQL/MariaDB in the migration.
- Compra/Venta resources are hand-written (Create/List/View, no Edit); Proveedor/Cliente/Producto/Usuario are "Manage" (modal) resources; Kardex and Lotes are read-only.

- **UI** replicates a mockup (product name: Sistema Inventario de Ventas Mi Roca): green theme, top navigation, dashboard (`Pages/Dashboard` + `Widgets/*`). Panel CSS lives in `frontend/assets/panel.css`, injected via a render hook; the PEPS-layers widget view is `frontend/views/filament/widgets/capas-peps.blade.php`. Filament closures inject by parameter *name* — name query params `$query`, not `$q`.

- **Sales have no price input.** `registrarVenta` values every unit at the `costo_unitario` of the lot it consumes (Bolivian PEPS); `detalle_ventas.precio_unitario` stores the average cost of the consumed lots and the sale `total` is the PEPS cost. Don't reintroduce a price field.
- **Kardex page** (`Pages/KardexPeps` + `Services/KardexPepsService`) rebuilds the Entradas | Salidas (per lot) | Saldos layout from compras/ventas REGISTRADAS and `detalle_venta_peps`, not from `movimientos_inventario` (which remains the audit log shown in the dashboard). `KardexPepsTest` reproduces the reference example (note: the reference image has a typo, 240×29 = 6.960).

## Notes
- Manual stock adjustments (`AJUSTE_ENTRADA`/`AJUSTE_SALIDA` by physical count) have no UI yet.
