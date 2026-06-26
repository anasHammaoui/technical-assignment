@extends('layouts.app')

@section('title', 'مستند جديد')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-royal-blue">إنشاء مستند</h1>
        <p class="mt-1 text-sm text-royal-blue/60">أنشئ فاتورة أو عرض سعر مع احتساب المجاميع لحظياً.</p>
    </div>

    @if ($errors->any())
        <div class="mb-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-700">
            <p class="font-semibold">يرجى تصحيح الأخطاء التالية:</p>
            <ul class="mt-2 list-disc space-y-1 pe-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('invoices.store') }}"
          id="invoice_form"
          data-customers-url="{{ route('customers.store') }}"
          class="overflow-hidden rounded-xl border border-royal-gold/40 bg-white shadow-sm">
        @csrf

        {{-- Header band --}}
        <div class="border-b-4 border-royal-gold bg-royal-blue px-6 py-5">
            <h2 class="text-lg font-semibold text-white">بيانات المستند</h2>
        </div>

        <div class="space-y-8 p-6">
            {{-- Type toggle --}}
            <div>
                <span class="mb-2 block text-sm font-medium text-royal-blue">نوع المستند</span>
                <div class="inline-flex rounded-lg border border-royal-gold/50 p-1">
                    @php($selectedType = old('type', 'invoice'))
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="invoice" class="peer sr-only" @checked($selectedType === 'invoice')>
                        <span class="block rounded-md px-5 py-1.5 text-sm font-medium text-royal-blue transition peer-checked:bg-royal-blue peer-checked:text-white">فاتورة</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="quotation" class="peer sr-only" @checked($selectedType === 'quotation')>
                        <span class="block rounded-md px-5 py-1.5 text-sm font-medium text-royal-blue transition peer-checked:bg-royal-blue peer-checked:text-white">عرض سعر</span>
                    </label>
                </div>
            </div>

            {{-- Customer --}}
            <div>
                <label for="customer_id" class="mb-2 block text-sm font-medium text-royal-blue">العميل</label>
                <div class="flex items-stretch gap-x-3">
                    <select name="customer_id" id="customer_id"
                            class="w-full max-w-md rounded-md border px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold @error('customer_id') border-red-500 @else border-gray-300 @enderror">
                        <option value="">— اختر عميلاً —</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                    <button type="button" id="open_customer_modal"
                            class="shrink-0 rounded-md border border-royal-gold px-4 text-sm font-medium text-royal-blue transition hover:bg-royal-gold/15">
                        ➕ عميل جديد
                    </button>
                </div>
                @error('customer_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Items table --}}
            <div>
                <span class="mb-2 block text-sm font-medium text-royal-blue">البنود</span>
                <div class="overflow-x-auto rounded-lg border border-royal-gold/30">
                    <table class="w-full min-w-[640px] border-collapse text-right">
                        <thead>
                            <tr class="bg-royal-blue/5 text-xs font-semibold text-royal-blue">
                                <th class="p-2 text-right">الوصف</th>
                                <th class="p-2">الكمية</th>
                                <th class="p-2">سعر الوحدة</th>
                                <th class="p-2">الخصم %</th>
                                <th class="p-2">الضريبة %</th>
                                <th class="p-2">الإجمالي</th>
                                <th class="p-2"></th>
                            </tr>
                        </thead>
                        <tbody id="items_body">
                            @php($oldItems = old('items'))
                            @if ($oldItems)
                                @foreach ($oldItems as $i => $item)
                                    @include('invoices.partials.item-row', ['index' => $i, 'item' => $item])
                                @endforeach
                            @else
                                @include('invoices.partials.item-row', ['index' => 0, 'item' => null])
                                @include('invoices.partials.item-row', ['index' => 1, 'item' => null])
                            @endif
                        </tbody>
                    </table>
                </div>

                <button type="button" id="add_row"
                        class="mt-3 rounded-md border border-royal-gold px-4 py-2 text-sm font-medium text-royal-blue transition hover:bg-royal-gold/15">
                    ➕ إضافة سطر
                </button>
                <span id="rows_hint" class="ms-2 text-xs text-royal-blue/50"></span>
            </div>

            {{-- Notes + Totals --}}
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <label for="notes" class="mb-2 block text-sm font-medium text-royal-blue">ملاحظات</label>
                    <textarea name="notes" id="notes" rows="4"
                              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold"
                              placeholder="ملاحظات اختيارية...">{{ old('notes') }}</textarea>
                </div>

                <div class="rounded-lg border border-royal-gold/40 bg-royal-cream p-4">
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-royal-blue/70">الإجمالي الفرعي</dt>
                            <dd class="font-medium text-royal-blue" data-total="subtotal">0.00</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-royal-blue/70">الخصم</dt>
                            <dd class="font-medium text-royal-blue" data-total="discount">0.00</dd>
                        </div>
                        <div class="flex justify-between border-b border-royal-gold/30 pb-2">
                            <dt class="text-royal-blue/70">الضريبة</dt>
                            <dd class="font-medium text-royal-blue" data-total="tax">0.00</dd>
                        </div>
                        <div class="flex items-center justify-between rounded-md bg-royal-gold px-3 py-2 text-royal-blue">
                            <dt class="font-bold">الإجمالي الكلي</dt>
                            <dd class="text-lg font-bold" data-total="grand">0.00</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Footer actions --}}
        <div class="flex justify-end gap-x-3 border-t border-royal-gold/30 bg-royal-cream px-6 py-4">
            <a href="{{ route('invoices.create') }}"
               class="rounded-lg border border-royal-gold px-5 py-2 text-sm font-medium text-royal-blue transition hover:bg-royal-gold/15">إفراغ</a>
            <button type="submit"
                    class="rounded-lg border border-transparent bg-royal-blue px-6 py-2 text-sm font-semibold text-white transition hover:border-royal-gold hover:bg-royal-blue-light">
                حفظ المستند
            </button>
        </div>
    </form>

    {{-- Row template cloned by JS for new rows --}}
    <template id="row_template">
        @include('invoices.partials.item-row', ['index' => '__INDEX__', 'item' => null])
    </template>

    {{-- Add-customer modal (vanilla JS toggle of `hidden`, no Bootstrap) --}}
    <div id="customer_modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4">
        <div class="w-full max-w-md overflow-hidden rounded-xl bg-white shadow-xl">
            <div class="flex items-center justify-between border-b-4 border-royal-gold bg-royal-blue px-5 py-3">
                <h3 class="font-semibold text-white">إضافة عميل جديد</h3>
                <button type="button" id="close_customer_modal" class="text-white/80 hover:text-white">✕</button>
            </div>
            <form id="customer_form" class="space-y-4 p-5">
                <div>
                    <label class="mb-1 block text-sm font-medium text-royal-blue">الاسم *</label>
                    <input type="text" name="name" required
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
                    <p class="mt-1 hidden text-sm text-red-600" data-error="name"></p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-royal-blue">الهاتف</label>
                    <input type="text" name="phone"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
                    <p class="mt-1 hidden text-sm text-red-600" data-error="phone"></p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-royal-blue">البريد الإلكتروني</label>
                    <input type="email" name="email"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
                    <p class="mt-1 hidden text-sm text-red-600" data-error="email"></p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-royal-blue">العنوان</label>
                    <input type="text" name="address"
                           class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
                    <p class="mt-1 hidden text-sm text-red-600" data-error="address"></p>
                </div>
                <div class="flex justify-end gap-x-3 pt-2">
                    <button type="button" id="cancel_customer_modal"
                            class="rounded-lg border border-royal-gold px-4 py-2 text-sm font-medium text-royal-blue transition hover:bg-royal-gold/15">إلغاء</button>
                    <button type="submit"
                            class="rounded-lg bg-royal-blue px-5 py-2 text-sm font-semibold text-white transition hover:bg-royal-blue-light">حفظ العميل</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // ── Invoice form: live totals, dynamic rows, add-customer modal ──────────
        // The math below MIRRORS App\Services\InvoiceCalculationService exactly.
        // It exists for a live preview only — the server always recomputes totals
        // and never trusts anything the browser submits.
        (function () {
            const MAX_ROWS = 20;
            const form = document.getElementById('invoice_form');
            const body = document.getElementById('items_body');
            const template = document.getElementById('row_template');
            const addBtn = document.getElementById('add_row');
            const hint = document.getElementById('rows_hint');
            let rowIndex = body.querySelectorAll('.js-item-row').length;

            const money = (n) => (Math.round((n + Number.EPSILON) * 100) / 100).toFixed(2);

            function computeLine(row) {
                const val = (field) => parseFloat(row.querySelector(`[data-field="${field}"]`)?.value) || 0;
                const subtotal = val('quantity') * val('unit_price');
                const discount = subtotal * (val('discount_percent') / 100);
                const afterDiscount = subtotal - discount;
                const tax = afterDiscount * (val('tax_percent') / 100);
                return { subtotal, discount, tax, total: afterDiscount + tax };
            }

            function recalc() {
                let subtotal = 0, discount = 0, tax = 0, grand = 0;
                body.querySelectorAll('.js-item-row').forEach((row) => {
                    const line = computeLine(row);
                    row.querySelector('[data-line-total]').textContent = money(line.total);
                    subtotal += line.subtotal;
                    discount += line.discount;
                    tax += line.tax;
                    grand += line.total;
                });
                form.querySelector('[data-total="subtotal"]').textContent = money(subtotal);
                form.querySelector('[data-total="discount"]').textContent = money(discount);
                form.querySelector('[data-total="tax"]').textContent = money(tax);
                form.querySelector('[data-total="grand"]').textContent = money(grand);
                updateRowControls();
            }

            function updateRowControls() {
                const count = body.querySelectorAll('.js-item-row').length;
                addBtn.disabled = count >= MAX_ROWS;
                addBtn.classList.toggle('opacity-50', count >= MAX_ROWS);
                hint.textContent = count >= MAX_ROWS ? `الحد الأقصى ${MAX_ROWS} بنود` : '';
            }

            function addRow() {
                if (body.querySelectorAll('.js-item-row').length >= MAX_ROWS) return;
                const html = template.innerHTML.replaceAll('__INDEX__', rowIndex++);
                const tmp = document.createElement('tbody');
                tmp.innerHTML = html.trim();
                body.appendChild(tmp.firstElementChild);
                recalc();
            }

            addBtn.addEventListener('click', addRow);

            // Live recalculation on any item input.
            body.addEventListener('input', recalc);

            // Remove a row (event delegation), keeping at least one row.
            body.addEventListener('click', (e) => {
                if (!e.target.closest('[data-remove-row]')) return;
                const rows = body.querySelectorAll('.js-item-row');
                if (rows.length > 1) {
                    e.target.closest('.js-item-row').remove();
                    recalc();
                }
            });

            recalc();

            // ── Add-customer modal ───────────────────────────────────────────────
            const modal = document.getElementById('customer_modal');
            const customerForm = document.getElementById('customer_form');
            const select = document.getElementById('customer_id');
            const csrf = document.querySelector('meta[name="csrf-token"]').content;

            const openModal = () => modal.classList.replace('hidden', 'flex');
            const closeModal = () => {
                modal.classList.replace('flex', 'hidden');
                clearCustomerErrors();
            };

            function clearCustomerErrors() {
                customerForm.querySelectorAll('[data-error]').forEach((el) => {
                    el.textContent = '';
                    el.classList.add('hidden');
                });
            }

            document.getElementById('open_customer_modal').addEventListener('click', openModal);
            document.getElementById('close_customer_modal').addEventListener('click', closeModal);
            document.getElementById('cancel_customer_modal').addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });

            customerForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                clearCustomerErrors();

                const response = await fetch(form.dataset.customersUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(Object.fromEntries(new FormData(customerForm))),
                });

                if (response.status === 422) {
                    const { errors } = await response.json();
                    Object.entries(errors).forEach(([field, messages]) => {
                        const el = customerForm.querySelector(`[data-error="${field}"]`);
                        if (el) { el.textContent = messages[0]; el.classList.remove('hidden'); }
                    });
                    return;
                }

                if (!response.ok) return;

                const { customer } = await response.json();
                const option = new Option(customer.name, customer.id, true, true);
                select.add(option);
                customerForm.reset();
                closeModal();
            });
        })();
    </script>
@endpush
