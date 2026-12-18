<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

// Shim solo para entornos de prueba sin ext-intl (p. ej. XAMPP). En producción se debe habilitar ext-intl.
if (! class_exists('IntlChar')) {
    class_alias(\Tests\Support\IntlCharShim::class, 'IntlChar');
}

abstract class TestCase extends BaseTestCase
{
    //
}
