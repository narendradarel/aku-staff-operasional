<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_is_redirected_from_home_to_login(): void
    {
        $this->get('/')->assertRedirectToRoute('dashboard');
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->get(route('login'))->assertOk()->assertViewIs('auth.login');
    }
}
