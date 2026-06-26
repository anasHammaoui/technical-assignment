<?php

namespace App\Services;

use App\Http\Controllers\InvoiceController;

/**
 * Single source of truth for invoice/quotation totals math.
 *
 * The frontend JS mirrors this exact logic for a live preview, but the server
 * NEVER trusts client-submitted totals — {@see InvoiceController}
 * always recomputes through this service before persisting.
 */
class InvoiceCalculationService
{
    /**
     * Recompute a single line item from its raw inputs.
     *
     * @param  array{description?: string, quantity: int|float|string, unit_price: int|float|string, discount_percent?: int|float|string|null, tax_percent?: int|float|string|null}  $item
     * @return array{description: string, quantity: float, unit_price: float, discount_percent: float, tax_percent: float, line_subtotal: float, line_discount: float, line_tax: float, line_total: float}
     */
    public function calculateLine(array $item): array
    {
        $quantity = (float) ($item['quantity'] ?? 0);
        $unitPrice = (float) ($item['unit_price'] ?? 0);
        $discountPercent = (float) ($item['discount_percent'] ?? 0);
        $taxPercent = (float) ($item['tax_percent'] ?? 0);

        $lineSubtotal = $quantity * $unitPrice;
        $lineDiscount = $lineSubtotal * ($discountPercent / 100);
        $lineAfterDiscount = $lineSubtotal - $lineDiscount;
        $lineTax = $lineAfterDiscount * ($taxPercent / 100);
        $lineTotal = $lineAfterDiscount + $lineTax;

        return [
            'description' => (string) ($item['description'] ?? ''),
            'quantity' => $this->round($quantity),
            'unit_price' => $this->round($unitPrice),
            'discount_percent' => $this->round($discountPercent),
            'tax_percent' => $this->round($taxPercent),
            'line_subtotal' => $this->round($lineSubtotal),
            'line_discount' => $this->round($lineDiscount),
            'line_tax' => $this->round($lineTax),
            'line_total' => $this->round($lineTotal),
        ];
    }

    /**
     * Recompute every line plus the invoice-level totals.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{items: array<int, array<string, float|string>>, subtotal: float, discount_total: float, tax_total: float, grand_total: float}
     */
    public function calculate(array $items): array
    {
        $lines = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;
        $grandTotal = 0.0;

        foreach ($items as $item) {
            $line = $this->calculateLine($item);

            $subtotal += $line['line_subtotal'];
            $discountTotal += $line['line_discount'];
            $taxTotal += $line['line_tax'];
            $grandTotal += $line['line_total'];

            $lines[] = $line;
        }

        return [
            'items' => $lines,
            'subtotal' => $this->round($subtotal),
            'discount_total' => $this->round($discountTotal),
            'tax_total' => $this->round($taxTotal),
            'grand_total' => $this->round($grandTotal),
        ];
    }

    private function round(float $value): float
    {
        return round($value, 2);
    }
}
