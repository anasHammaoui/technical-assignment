<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="utf-8">
    {{--
      ARABIC FONT FOR DOMPDF
      ----------------------
      DomPDF's built-in fonts (DejaVu, Helvetica, …) do NOT contain Arabic
      glyphs, so Arabic text renders as empty boxes. We register the bundled
      Amiri TTF (OFL, stored in storage/fonts/) via @font-face. DomPDF loads
      and caches it on first render because `font_dir`/`font_cache` in
      config/dompdf.php point at storage/fonts and `chroot` covers base_path().

      The font files are referenced by absolute filesystem path through
      storage_path() — DomPDF reads them directly (no HTTP / isRemoteEnabled
      needed). See README "PDF / Arabic" for the known shaping limitation.

      RTL LAYOUT NOTE
      ---------------
      DomPDF does NOT reorder table cells for `direction: rtl` (nor for a
      `dir="rtl"` attribute) — it always lays cells out left-to-right. So the
      columns/blocks below are authored in REVERSED source order on purpose so
      they render right-to-left visually (description ends up on the right, the
      totals box on the right, etc.). Inline text direction is still handled by
      `App\Support\ArabicGlyphShaper` via the `@ar()` directive.
    --}}
    <style>
        @font-face {
            font-family: 'Amiri';
            font-style: normal;
            font-weight: 400;
            src: url("{{ storage_path('fonts/Amiri-Regular.ttf') }}") format('truetype');
        }
        @font-face {
            font-family: 'Amiri';
            font-style: normal;
            font-weight: 700;
            src: url("{{ storage_path('fonts/Amiri-Bold.ttf') }}") format('truetype');
        }

        * { font-family: 'Amiri', sans-serif; }

        @page { margin: 24px; }

        /*
         | direction: ltr is intentional. ArabicGlyphShaper (the "ar" Blade
         | directive) already emits text in final VISUAL order; DomPDF's own
         | bidi would re-flip it and fight the shaper. Forcing LTR makes DomPDF
         | render the shaped glyphs verbatim, and RTL appearance is achieved by
         | right-aligning text + reversing column source order (see notes above).
         */
        body {
            direction: ltr;
            color: #1a1a1a;
            font-size: 12px;
        }

        table { width: 100%; border-collapse: collapse; }

        .header {
            background-color: #14213d;
            color: #ffffff;
            padding: 16px 18px;
            border-bottom: 4px solid #c9a227;
        }
        .header .doc-type { color: #e6c75b; font-size: 11px; }
        .header .doc-number { font-size: 20px; font-weight: 700; margin-top: 4px; }
        .header .meta { font-size: 11px; }

        .section-title {
            font-weight: 700;
            color: #14213d;
            border-bottom: 1px solid #c9a227;
            padding-bottom: 3px;
            margin: 18px 0 8px;
            text-align: right;
        }

        .customer td { padding: 3px 0; text-align: right; }

        .items th {
            background-color: #f1f2f5;
            color: #14213d;
            font-size: 11px;
            padding: 7px;
            text-align: center;
            border-bottom: 1px solid #c9a227;
        }
        .items td {
            padding: 7px;
            text-align: center;
            border-bottom: 1px solid #e7dfca;
        }
        .items .desc { text-align: right; }

        .totals { width: 100%; margin-top: 14px; }
        .totals td { padding: 5px 8px; }
        .totals .label { text-align: right; color: #555; }
        .totals .value { text-align: left; font-weight: 700; color: #14213d; }
        .totals .grand td {
            background-color: #c9a227;
            color: #14213d;
            font-weight: 700;
            font-size: 14px;
        }

        .notes { margin-top: 10px; font-size: 11px; color: #333; text-align: right; }
    </style>
</head>
<body>
    @php
        // Build full "label: value" lines as single strings so the shaper
        // handles each line's bidi as one unit (precomputed to keep nested
        // calls out of the @ar() directive).
        $dateLine = 'التاريخ: '.$invoice->created_at->format('Y-m-d');
        $nameLine = 'الاسم: '.$invoice->customer->name;
        $phoneLine = 'الهاتف: '.($invoice->customer->phone ?: '—');
        $emailLine = 'البريد: '.($invoice->customer->email ?: '—');
        $addressLine = 'العنوان: '.($invoice->customer->address ?: '—');
    @endphp

    {{-- Header: date on the left, document type + number on the right --}}
    <div class="header">
        <table>
            <tr>
                <td style="text-align: left;" class="meta">
                    @ar($dateLine)
                </td>
                <td style="text-align: right;">
                    <div class="doc-type">@ar($invoice->typeLabel())</div>
                    <div class="doc-number">{{ $invoice->invoice_number }}</div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">@ar('بيانات العميل')</div>
    {{-- Cells authored right-to-left: primary field is the rightmost cell. --}}
    <table class="customer">
        <tr>
            <td style="width: 50%;">@ar($phoneLine)</td>
            <td style="width: 50%;">@ar($nameLine)</td>
        </tr>
        <tr>
            <td>@ar($addressLine)</td>
            <td>@ar($emailLine)</td>
        </tr>
    </table>

    <div class="section-title">@ar('البنود')</div>
    {{-- Columns reversed so "الوصف" lands on the right, "الإجمالي" on the left. --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width: 16%;">@ar('الإجمالي')</th>
                <th style="width: 13%;">@ar('الضريبة') %</th>
                <th style="width: 13%;">@ar('الخصم') %</th>
                <th style="width: 15%;">@ar('سعر الوحدة')</th>
                <th style="width: 13%;">@ar('الكمية')</th>
                <th style="width: 30%;">@ar('الوصف')</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ number_format($item->line_total, 2) }}</td>
                    <td>{{ rtrim(rtrim($item->tax_percent, '0'), '.') ?: '0' }}</td>
                    <td>{{ rtrim(rtrim($item->discount_percent, '0'), '.') ?: '0' }}</td>
                    <td>{{ number_format($item->unit_price, 2) }}</td>
                    <td>{{ rtrim(rtrim($item->quantity, '0'), '.') }}</td>
                    <td class="desc">@ar($item->description)</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Totals box pinned to the right: spacer cell on the left. --}}
    <table>
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
                <table class="totals">
                    <tr>
                        <td class="value">{{ number_format($invoice->subtotal, 2) }}</td>
                        <td class="label">@ar('الإجمالي الفرعي')</td>
                    </tr>
                    <tr>
                        <td class="value">{{ number_format($invoice->discount_total, 2) }}</td>
                        <td class="label">@ar('الخصم')</td>
                    </tr>
                    <tr>
                        <td class="value">{{ number_format($invoice->tax_total, 2) }}</td>
                        <td class="label">@ar('الضريبة')</td>
                    </tr>
                    <tr class="grand">
                        <td class="value">{{ number_format($invoice->grand_total, 2) }}</td>
                        <td class="label" style="color: #14213d;">@ar('الإجمالي الكلي')</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($invoice->notes)
        <div class="section-title">@ar('ملاحظات')</div>
        <div class="notes">@ar($invoice->notes)</div>
    @endif
</body>
</html>
