<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Repositories\Interfaces\CustomerRepositoryInterface;
use App\Repositories\Interfaces\InvoiceRepositoryInterface;
use App\Services\InvoiceCalculationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceRepositoryInterface $invoices,
        private readonly CustomerRepositoryInterface $customers,
        private readonly InvoiceCalculationService $calculator,
    ) {}

    /**
     * Show the create form for an invoice / quotation.
     */
    public function create(): View
    {
        return view('invoices.create', [
            'customers' => $this->customers->all(),
        ]);
    }

    /**
     * Validate, recompute all totals server-side (client totals are never
     * trusted), then persist the invoice with its items.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Source of truth: recompute every line + the invoice totals here,
        // ignoring any totals the browser may have submitted.
        $computed = $this->calculator->calculate($validated['items']);

        $attributes = [
            'customer_id' => $validated['customer_id'],
            'type' => $validated['type'],
            'invoice_number' => $this->invoices->generateInvoiceNumber($validated['type']),
            'subtotal' => $computed['subtotal'],
            'discount_total' => $computed['discount_total'],
            'tax_total' => $computed['tax_total'],
            'grand_total' => $computed['grand_total'],
            'notes' => $validated['notes'] ?? null,
        ];

        $items = array_map(static fn (array $line): array => [
            'description' => $line['description'],
            'quantity' => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'discount_percent' => $line['discount_percent'],
            'tax_percent' => $line['tax_percent'],
            'line_total' => $line['line_total'],
        ], $computed['items']);

        $invoice = $this->invoices->createWithItems($attributes, $items);

        return redirect()
            ->route('invoices.show', $invoice)
            ->with('status', 'تم حفظ المستند بنجاح.');
    }

    /**
     * Read-only view of a saved invoice / quotation.
     */
    public function show(int $invoice): View
    {
        return view('invoices.show', [
            'invoice' => $this->invoices->findWithRelations($invoice),
        ]);
    }

    /**
     * Stream a DomPDF-rendered version of the document.
     */
    public function pdf(int $invoice): Response
    {
        $model = $this->invoices->findWithRelations($invoice);

        $pdf = Pdf::loadView('invoices.pdf', ['invoice' => $model])
            ->setPaper('a4');

        return $pdf->stream("{$model->invoice_number}.pdf");
    }
}
