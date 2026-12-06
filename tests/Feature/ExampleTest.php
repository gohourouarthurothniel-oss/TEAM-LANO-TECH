<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_login_page_renders(): void
    {
        $this->withoutVite();

        $response = $this->get('/pro/login');

        $response->assertOk();
        $response->assertSee('Espace professionnel');
        $response->assertSee('admin@sentinelle-sante.ci');
    }
}
