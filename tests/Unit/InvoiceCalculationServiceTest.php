<?php

namespace Tests\Unit;

use App\Services\InvoiceCalculationService;
use PHPUnit\Framework\TestCase;

class InvoiceCalculationServiceTest extends TestCase
{
    private InvoiceCalculationService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new InvoiceCalculationService;
    }

    public function test_it_calculates_a_single_line_with_discount_and_tax(): void
    {
        // 10 * 100 = 1000; -10% = 900; +15% tax = 1035
        $line = $this->service->calculateLine([
            'description' => 'بند',
            'quantity' => 10,
            'unit_price' => 100,
            'discount_percent' => 10,
            'tax_percent' => 15,
        ]);

        $this->assertSame(1000.0, $line['line_subtotal']);
        $this->assertSame(100.0, $line['line_discount']);
        $this->assertSame(135.0, $line['line_tax']);
        $this->assertSame(1035.0, $line['line_total']);
    }

    public function test_it_defaults_missing_discount_and_tax_to_zero(): void
    {
        $line = $this->service->calculateLine([
            'quantity' => 2,
            'unit_price' => 50,
        ]);

        $this->assertSame(100.0, $line['line_subtotal']);
        $this->assertSame(0.0, $line['line_discount']);
        $this->assertSame(0.0, $line['line_tax']);
        $this->assertSame(100.0, $line['line_total']);
    }

    public function test_it_aggregates_invoice_totals_across_lines(): void
    {
        $result = $this->service->calculate([
            ['quantity' => 10, 'unit_price' => 100, 'discount_percent' => 10, 'tax_percent' => 15],
            ['quantity' => 1, 'unit_price' => 200, 'discount_percent' => 0, 'tax_percent' => 0],
        ]);

        $this->assertSame(1200.0, $result['subtotal']);
        $this->assertSame(100.0, $result['discount_total']);
        $this->assertSame(135.0, $result['tax_total']);
        $this->assertSame(1235.0, $result['grand_total']);
        $this->assertCount(2, $result['items']);
    }

    public function test_it_rounds_monetary_values_to_two_decimals(): void
    {
        // 3 * 9.99 = 29.97; 7.5% tax = 2.24775 -> rounds to 2.25
        $line = $this->service->calculateLine([
            'quantity' => 3,
            'unit_price' => 9.99,
            'tax_percent' => 7.5,
        ]);

        $this->assertSame(2.25, $line['line_tax']);
        $this->assertSame(32.22, $line['line_total']);
    }
}
