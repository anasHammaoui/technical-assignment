<?php

namespace App\Repositories\Interfaces;

use App\Models\Invoice;

interface InvoiceRepositoryInterface
{
    public function findWithRelations(int $id): Invoice;

    /**
     * Persist an invoice together with its line items inside a transaction.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createWithItems(array $attributes, array $items): Invoice;

    /**
     * Generate the next sequential, unique document number (e.g. INV-2026-0001).
     */
    public function generateInvoiceNumber(string $type): string;
}
