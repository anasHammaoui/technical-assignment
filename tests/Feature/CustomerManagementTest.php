<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_customer_and_returns_json(): void
    {
        $response = $this->postJson(route('customers.store'), [
            'name' => 'عميل جديد',
            'phone' => '+962790000000',
            'email' => 'new@example.com',
            'address' => 'عمّان',
        ]);

        $response->assertCreated()
            ->assertJsonPath('customer.name', 'عميل جديد')
            ->assertJsonPath('customer.email', 'new@example.com');

        $this->assertDatabaseHas('customers', ['email' => 'new@example.com']);
    }

    public function test_it_requires_a_name(): void
    {
        $this->postJson(route('customers.store'), [
            'email' => 'no-name@example.com',
        ])->assertStatus(422)->assertJsonValidationErrors('name');

        $this->assertDatabaseCount('customers', 0);
    }

    public function test_it_validates_email_format(): void
    {
        $this->postJson(route('customers.store'), [
            'name' => 'عميل',
            'email' => 'not-an-email',
        ])->assertStatus(422)->assertJsonValidationErrors('email');
    }
}
