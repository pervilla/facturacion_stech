<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * La raíz redirige a la tienda.
     */
    public function test_la_raiz_redirige_a_la_tienda(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/tienda');
    }

    public function test_el_login_responde_correctamente(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }
}
