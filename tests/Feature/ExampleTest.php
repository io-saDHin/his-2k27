<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guests landing on / see the public hospital website.
     */
    public function test_guests_see_the_public_landing_page(): void
    {
        $this->get('/')->assertOk();
    }
}
