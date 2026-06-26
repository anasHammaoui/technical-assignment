{{--
    A single invoice line row. Reused in two places:
      1. Server-side initial / old-input rows (real $index).
      2. The <template> cloned by JS for new rows (index "__INDEX__").
    $item may be null (blank row) or an array of old input values.
--}}
@php($item = $item ?? [])
<tr class="js-item-row border-b border-royal-gold/20 align-top">
    <td class="p-2">
        <input type="text" name="items[{{ $index }}][description]" data-field="description"
               value="{{ $item['description'] ?? '' }}"
               class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm focus:border-royal-gold focus:ring-1 focus:ring-royal-gold"
               placeholder="وصف البند">
    </td>
    <td class="p-2 w-24">
        <input type="number" step="0.01" min="0" name="items[{{ $index }}][quantity]" data-field="quantity"
               value="{{ $item['quantity'] ?? '' }}"
               class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm text-center focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
    </td>
    <td class="p-2 w-28">
        <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_price]" data-field="unit_price"
               value="{{ $item['unit_price'] ?? '' }}"
               class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm text-center focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
    </td>
    <td class="p-2 w-20">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $index }}][discount_percent]" data-field="discount_percent"
               value="{{ $item['discount_percent'] ?? '0' }}"
               class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm text-center focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
    </td>
    <td class="p-2 w-20">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $index }}][tax_percent]" data-field="tax_percent"
               value="{{ $item['tax_percent'] ?? '0' }}"
               class="w-full rounded-md border border-gray-300 px-2 py-1.5 text-sm text-center focus:border-royal-gold focus:ring-1 focus:ring-royal-gold">
    </td>
    <td class="p-2 w-28 text-center text-sm font-semibold text-royal-blue" data-line-total>0.00</td>
    <td class="p-2 w-10 text-center">
        <button type="button" data-remove-row
                class="rounded-md px-2 py-1 text-red-500 transition hover:bg-red-50"
                title="حذف السطر">✕</button>
    </td>
</tr>
