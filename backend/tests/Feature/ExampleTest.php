<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_redirects_guests_to_the_portal_login(): void
    {
        $this->get('/')->assertRedirect(route('filament.portal.auth.login'));
    }
}
