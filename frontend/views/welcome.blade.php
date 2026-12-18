<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ url('/frontend-assets/styles.css') }}">
</head>
<body>
<main>
    <img src="{{ url('/frontend-assets/logo.svg') }}" alt="Logo" width="64" height="64">
    <h1>KardexPro · Inventario de Tienda de Televisores</h1>
    <p>Control de existencias con valuación <strong>PEPS (FIFO)</strong>, Kardex y trazabilidad por lotes.</p>
    <ul>
        <li>Compras = lotes de ingreso</li>
        <li>Ventas consumen primero los lotes más antiguos</li>
        <li>Kardex y alertas de stock mínimo</li>
    </ul>
    <a class="btn" href="{{ url('/admin') }}">Ingresar al panel</a>
</main>
</body>
</html>
