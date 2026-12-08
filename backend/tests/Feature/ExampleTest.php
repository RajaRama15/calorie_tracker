<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_redirects_guest_to_coach_login_screen(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->get('/login')->assertOk();
    }
}
