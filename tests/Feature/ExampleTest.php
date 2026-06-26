<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The root path redirects to the create-document screen.
     */
    public function test_the_root_redirects_to_the_invoice_create_screen(): void
    {
        $this->get('/')->assertRedirect(route('invoices.create'));
    }
}
