<?php

use Illuminate\Support\Facades\Route;

// Vistas y recursos estáticos del frontend (carpeta ../frontend).
Route::view('/', 'welcome');

Route::get('/frontend-assets/{file}', function (string $file) {
    $path = base_path('../frontend/assets/' . basename($file));
    abort_unless(is_file($path), 404);
    $mime = str_ends_with($path, '.svg') ? 'image/svg+xml' : (str_ends_with($path, '.css') ? 'text/css' : null);

    return response()->file($path, $mime ? ['Content-Type' => $mime] : []);
})->where('file', '[A-Za-z0-9._-]+');
