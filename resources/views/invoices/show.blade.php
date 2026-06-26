@extends('layouts.app')

@section('title', $invoice->invoice_number)

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-royal-blue">{{ $invoice->typeLabel() }} — {{ $invoice->invoice_number }}</h1>
            <p class="mt-1 text-sm text-royal-blue/60">{{ $invoice->created_at->format('Y-m-d H:i') }}</p>
        </div>
        <a href="{{ route('invoices.pdf', $invoice) }}" target="_blank"
           class="rounded-lg border border-transparent bg-royal-blue px-6 py-2 text-sm font-semibold text-white transition hover:border-royal-gold hover:bg-royal-blue-light">
            تحميل PDF
        </a>
    </div>

    <div class="overflow-hidden rounded-xl border border-royal-gold/40 bg-white shadow-sm">
        {{-- Header band --}}
        <div class="flex items-start justify-between border-b-4 border-royal-gold bg-royal-blue px-6 py-6 text-white">
            <div>
                <p class="text-xs uppercase tracking-wide text-royal-gold-light">{{ $invoice->typeLabel() }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $invoice->invoice_number }}</p>
            </div>
            <div class="text-left text-sm">
                <p class="text-royal-gold-light">التاريخ</p>
                <p class="font-medium">{{ $invoice->created_at->format('Y-m-d') }}</p>
            </div>
        </div>

        <div class="space-y-8 p-6">
            {{-- Customer --}}
            <div>
                <h2 class="mb-2 border-b border-royal-gold/30 pb-1 text-sm font-semibold text-royal-blue">بيانات العميل</h2>
                <div class="grid gap-1 text-sm text-royal-ink/80 sm:grid-cols-2">
                    <p><span class="text-royal-blue/60">الاسم:</span> {{ $invoice->customer->name }}</p>
                    @if ($invoice->customer->phone)
                        <p><span class="text-royal-blue/60">الهاتف:</span> {{ $invoice->customer->phone }}</p>
                    @endif
                    @if ($invoice->customer->email)
                        <p><span class="text-royal-blue/60">البريد:</span> {{ $invoice->customer->email }}</p>
                    @endif
                    @if ($invoice->customer->address)
                        <p><span class="text-royal-blue/60">العنوان:</span> {{ $invoice->customer->address }}</p>
                    @endif
                </div>
            </div>

            {{-- Items --}}
            <div class="overflow-x-auto rounded-lg border border-royal-gold/30">
                <table class="w-full min-w-[640px] border-collapse text-right text-sm">
                    <thead>
                        <tr class="bg-royal-blue/5 text-xs font-semibold text-royal-blue">
                            <th class="p-3 text-right">الوصف</th>
                            <th class="p-3">الكمية</th>
                            <th class="p-3">سعر الوحدة</th>
                            <th class="p-3">الخصم %</th>
                            <th class="p-3">الضريبة %</th>
                            <th class="p-3">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-royal-gold/20">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="p-3">{{ $item->description }}</td>
                                <td class="p-3 text-center">{{ rtrim(rtrim($item->quantity, '0'), '.') }}</td>
                                <td class="p-3 text-center">{{ number_format($item->unit_price, 2) }}</td>
                                <td class="p-3 text-center">{{ rtrim(rtrim($item->discount_percent, '0'), '.') ?: '0' }}</td>
                                <td class="p-3 text-center">{{ rtrim(rtrim($item->tax_percent, '0'), '.') ?: '0' }}</td>
                                <td class="p-3 text-center font-semibold text-royal-blue">{{ number_format($item->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totals --}}
            <div class="flex justify-start">
                <dl class="w-full max-w-xs space-y-2 rounded-lg border border-royal-gold/40 bg-royal-cream p-4 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-royal-blue/70">الإجمالي الفرعي</dt>
                        <dd class="font-medium text-royal-blue">{{ number_format($invoice->subtotal, 2) }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-royal-blue/70">الخصم</dt>
                        <dd class="font-medium text-royal-blue">{{ number_format($invoice->discount_total, 2) }}</dd>
                    </div>
                    <div class="flex justify-between border-b border-royal-gold/30 pb-2">
                        <dt class="text-royal-blue/70">الضريبة</dt>
                        <dd class="font-medium text-royal-blue">{{ number_format($invoice->tax_total, 2) }}</dd>
                    </div>
                    <div class="flex items-center justify-between rounded-md bg-royal-gold px-3 py-2 text-royal-blue">
                        <dt class="font-bold">الإجمالي الكلي</dt>
                        <dd class="text-lg font-bold">{{ number_format($invoice->grand_total, 2) }}</dd>
                    </div>
                </dl>
            </div>

            @if ($invoice->notes)
                <div>
                    <h2 class="mb-2 border-b border-royal-gold/30 pb-1 text-sm font-semibold text-royal-blue">ملاحظات</h2>
                    <p class="whitespace-pre-line text-sm text-royal-ink/80">{{ $invoice->notes }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection
