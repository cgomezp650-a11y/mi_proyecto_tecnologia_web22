<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendTest extends TestCase
{
    public function test_portada_y_assets_del_frontend(): void
    {
        $this->get('/')->assertOk()->assertSee('PEPS');
        $this->get('/frontend-assets/styles.css')->assertOk();
        $this->get('/frontend-assets/nada.css')->assertNotFound();
    }
}
