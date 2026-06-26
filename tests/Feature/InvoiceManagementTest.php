<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_form_is_displayed(): void
    {
        Customer::factory()->create();

        $this->get(route('invoices.create'))
            ->assertOk()
            ->assertSee('إنشاء مستند');
    }

    public function test_it_stores_an_invoice_with_items_and_redirects_to_show(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->post(route('invoices.store'), [
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'notes' => 'ملاحظة',
            'items' => [
                ['description' => 'بند ١', 'quantity' => 10, 'unit_price' => 100, 'discount_percent' => 10, 'tax_percent' => 15],
                ['description' => 'بند ٢', 'quantity' => 1, 'unit_price' => 200, 'discount_percent' => 0, 'tax_percent' => 0],
            ],
        ]);

        $invoice = Invoice::first();

        $response->assertRedirect(route('invoices.show', $invoice));

        $this->assertDatabaseHas('invoices', [
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'invoice_number' => 'INV-'.now()->year.'-0001',
            'subtotal' => 1200.00,
            'discount_total' => 100.00,
            'tax_total' => 135.00,
            'grand_total' => 1235.00,
        ]);
        $this->assertDatabaseCount('invoice_items', 2);
    }

    public function test_server_recomputes_and_ignores_client_submitted_totals(): void
    {
        $customer = Customer::factory()->create();

        // Client tries to tamper with totals; server must ignore them.
        $this->post(route('invoices.store'), [
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'subtotal' => 1,
            'discount_total' => 1,
            'tax_total' => 1,
            'grand_total' => 1,
            'items' => [
                ['description' => 'بند', 'quantity' => 2, 'unit_price' => 50, 'discount_percent' => 0, 'tax_percent' => 0],
            ],
        ]);

        $this->assertDatabaseHas('invoices', [
            'subtotal' => 100.00,
            'grand_total' => 100.00,
        ]);
    }

    public function test_quotation_gets_a_quo_prefixed_number(): void
    {
        $customer = Customer::factory()->create();

        $this->post(route('invoices.store'), [
            'customer_id' => $customer->id,
            'type' => 'quotation',
            'items' => [
                ['description' => 'بند', 'quantity' => 1, 'unit_price' => 100],
            ],
        ]);

        $this->assertDatabaseHas('invoices', [
            'type' => 'quotation',
            'invoice_number' => 'QUO-'.now()->year.'-0001',
        ]);
    }

    public function test_invoice_numbers_increment_sequentially(): void
    {
        $customer = Customer::factory()->create();

        foreach (range(1, 2) as $ignored) {
            $this->post(route('invoices.store'), [
                'customer_id' => $customer->id,
                'type' => 'invoice',
                'items' => [['description' => 'بند', 'quantity' => 1, 'unit_price' => 10]],
            ]);
        }

        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-'.now()->year.'-0001']);
        $this->assertDatabaseHas('invoices', ['invoice_number' => 'INV-'.now()->year.'-0002']);
    }

    public function test_it_requires_at_least_one_item(): void
    {
        $customer = Customer::factory()->create();

        $this->post(route('invoices.store'), [
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'items' => [],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_it_validates_customer_and_type(): void
    {
        $this->post(route('invoices.store'), [
            'customer_id' => 9999,
            'type' => 'bogus',
            'items' => [['description' => 'بند', 'quantity' => 1, 'unit_price' => 10]],
        ])->assertSessionHasErrors(['customer_id', 'type']);
    }

    public function test_it_rejects_out_of_range_discount_and_tax(): void
    {
        $customer = Customer::factory()->create();

        $this->post(route('invoices.store'), [
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'items' => [
                ['description' => 'بند', 'quantity' => 1, 'unit_price' => 10, 'discount_percent' => 150, 'tax_percent' => -5],
            ],
        ])->assertSessionHasErrors(['items.0.discount_percent', 'items.0.tax_percent']);
    }

    public function test_show_page_renders_the_saved_invoice(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'invoice_number' => 'INV-2026-0001',
            'subtotal' => 100, 'discount_total' => 0, 'tax_total' => 0, 'grand_total' => 100,
        ]);
        $invoice->items()->create([
            'description' => 'بند تجريبي', 'quantity' => 1, 'unit_price' => 100, 'line_total' => 100,
        ]);

        $this->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('INV-2026-0001')
            ->assertSee('بند تجريبي');
    }

    public function test_pdf_route_streams_a_pdf(): void
    {
        $customer = Customer::factory()->create();
        $invoice = Invoice::create([
            'customer_id' => $customer->id,
            'type' => 'invoice',
            'invoice_number' => 'INV-2026-0001',
            'subtotal' => 100, 'discount_total' => 0, 'tax_total' => 0, 'grand_total' => 100,
        ]);
        $invoice->items()->create([
            'description' => 'بند', 'quantity' => 1, 'unit_price' => 100, 'line_total' => 100,
        ]);

        $response = $this->get(route('invoices.pdf', $invoice));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
    }
}
