<?php

namespace App\Repositories\Eloquent;

use App\Models\Invoice;
use App\Repositories\Interfaces\InvoiceRepositoryInterface;
use Illuminate\Support\Facades\DB;

class InvoiceRepository implements InvoiceRepositoryInterface
{
    public function findWithRelations(int $id): Invoice
    {
        return Invoice::with(['customer', 'items'])->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createWithItems(array $attributes, array $items): Invoice
    {
        return DB::transaction(function () use ($attributes, $items): Invoice {
            /** @var Invoice $invoice */
            $invoice = Invoice::create($attributes);

            $invoice->items()->createMany($items);

            return $invoice->load(['customer', 'items']);
        });
    }

    /**
     * Build the next document number, e.g. INV-2026-0001 / QUO-2026-0042.
     *
     * The sequence is scoped to the document type and the current year and is
     * derived from the highest existing number to stay gap-tolerant.
     */
    public function generateInvoiceNumber(string $type): string
    {
        $prefix = $type === 'quotation' ? 'QUO' : 'INV';
        $year = (string) now()->year;
        $search = "{$prefix}-{$year}-";

        return DB::transaction(function () use ($prefix, $year, $search): string {
            $latest = DB::table('invoices')
                ->where('invoice_number', 'like', $search.'%')
                ->lockForUpdate()
                ->orderByDesc('invoice_number')
                ->value('invoice_number');

            $next = $latest !== null
                ? ((int) substr((string) $latest, -4)) + 1
                : 1;

            return sprintf('%s-%s-%04d', $prefix, $year, $next);
        });
    }
}
