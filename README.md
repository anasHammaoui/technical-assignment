# Arabic RTL Invoice / Quotation Module

A small, production-quality Laravel module for creating Arabic **invoices** (فاتورة)
and **quotations** (عرض سعر), with live totals, an RTL "Royale" themed UI, and
Arabic-capable PDF export.

This is a technical-assessment sample — deliberately scoped to the feature set
below, but built with the structure and conventions of a real application.

---

## 1. Stack & versions

| | |
|---|---|
| Framework | **Laravel 13** (`laravel/framework ^13.8`) |
| PHP | 8.3 |
| Database | **MySQL 8** |
| Frontend | Blade + vanilla JS, **Tailwind CSS v4** (via `@tailwindcss/vite`) |
| PDF | **`barryvdh/laravel-dompdf` v3** (`dompdf/dompdf ^3.0`) |
| Tests | PHPUnit 12 (run against an in-memory SQLite database) |

> **Tailwind note.** This project uses **Tailwind v4**, which is configured in
> CSS (`@theme` in `resources/css/app.css`), *not* a `tailwind.config.js`. The
> royal palette and the Arabic font are therefore declared there. RTL is handled
> with the `dir="rtl"` attribute plus Tailwind's built-in `rtl:` variants —
> no plugin needed.

---

## 2. Setup (fresh clone)

```bash
composer install

# Environment
cp .env.example .env
php artisan key:generate

# Frontend assets (Tailwind v4 + Cairo font bundled via Vite)
npm install
npm run build        # or `npm run dev` for the Vite dev server
```

Then create the database and point `.env` at it. With MySQL:

```sql
CREATE DATABASE invoice CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```dotenv
# .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=invoice
DB_USERNAME=root
DB_PASSWORD=your_password
```

> Prefer zero setup? The code is database-agnostic — set `DB_CONNECTION=sqlite`
> and `touch database/database.sqlite` instead, and everything works unchanged.

## 3. Migrate & seed

```bash
php artisan migrate --seed
```

This creates the `customers`, `invoices`, and `invoice_items` tables and seeds
**3 placeholder demo customers** (e.g. `عميل تجريبي ١` — no real personal data).

## 4. Run

```bash
php artisan serve
# then open http://127.0.0.1:8000  (redirects to /invoices/create)
```

Use `npm run dev` alongside `php artisan serve` if you want hot asset reloading,
otherwise `npm run build` once is enough.

## 5. Tests

```bash
php artisan test --compact
```

Covers the calculation service, the Arabic shaper, invoice creation (including
**server-side recompute that ignores tampered client totals**), validation
(happy/failure/edge paths), customer AJAX creation, and the PDF route.

---

## 6. What it does

- **`/invoices/create`** — pick a document type (فاتورة / عرض سعر), choose a
  customer (or add one inline via an AJAX modal — no page reload), add up to 20
  line items, and watch every line total plus the invoice grand total update
  **live** in vanilla JS.
- **`/invoices/{id}`** — read-only document view in the same theme, with a
  **تحميل PDF** button.
- **`/invoices/{id}/pdf`** — streamed DomPDF document.

### Calculation rules (frontend preview === backend source of truth)

```
line_subtotal       = quantity * unit_price
line_discount       = line_subtotal * (discount_percent / 100)
line_after_discount = line_subtotal - line_discount
line_tax            = line_after_discount * (tax_percent / 100)
line_total          = line_after_discount + line_tax
```

Invoice totals are the sums of the per-line values. `App\Services\InvoiceCalculationService`
is the single source of truth: the JS mirrors it for the live preview, but the
controller **always recomputes server-side** and never trusts submitted totals.

---

## 7. Architecture (repository pattern)

Controllers depend on **interfaces** only (constructor injection) — no Eloquent
calls in controllers.

```
app/
  Models/                Customer, Invoice, InvoiceItem
  Repositories/
    Interfaces/          CustomerRepositoryInterface, InvoiceRepositoryInterface
    Eloquent/            CustomerRepository, InvoiceRepository
  Services/              InvoiceCalculationService  (totals math)
  Support/               ArabicGlyphShaper          (PDF Arabic shaping + bidi)
  Http/
    Controllers/         CustomerController, InvoiceController
    Requests/            StoreCustomerRequest, StoreInvoiceRequest
  Providers/             RepositoryServiceProvider  (binds interfaces → Eloquent)
```

`RepositoryServiceProvider` is registered in `bootstrap/providers.php`
(Laravel 11+ default location).

---

## 8. PDF & Arabic font handling (the tricky part)

Getting a correct Arabic PDF out of DomPDF takes three independent pieces — an
Arabic **font**, glyph **shaping + bidi**, and RTL **page layout** — because
DomPDF provides none of them out of the box:

**a) An Arabic font.** The **Amiri** font (SIL OFL) is bundled in
`storage/fonts/` (`Amiri-Regular.ttf`, `Amiri-Bold.ttf`) and registered in the
PDF view (`resources/views/invoices/pdf.blade.php`) via `@font-face`, pointing at
the files by absolute path through `storage_path()`. DomPDF reads and caches them
on first render — `font_dir`/`font_cache` in `config/dompdf.php` already point at
`storage/fonts/`, and `chroot` covers the base path, so no remote access is
required.

**b) Arabic shaping + bidi.** A font alone is **not** enough. DomPDF lays glyphs
strictly left-to-right and does **no** Arabic *shaping* (joining letters into
their initial/medial/final forms) and **no** bidirectional reordering — so raw
Arabic comes out disconnected and mirror-ordered. Rather than add another
dependency (out of scope), `App\Support\ArabicGlyphShaper` does this in-app:

1. maps each Arabic letter to its correct Unicode presentation form based on its
   neighbours (including the lam-alef ligatures), then
2. visually reorders each line for RTL, keeping Latin/number runs (and the `@`,
   `.`, `+`, `-` inside them) left-to-right so phones, emails, dates and amounts
   stay readable. A `:` is treated as a neutral so it stays attached to its
   Arabic label (`الاسم: …`) instead of drifting to the wrong end of the line.

It is exposed to the PDF view through the `@ar(...)` Blade directive (registered
in `AppServiceProvider`). Each full `label: value` string is passed through it as
**one unit** so the line's ordering is computed as a whole. Scope: printable
letters, digits, and common punctuation — tashkeel/diacritics are intentionally
out of scope. For a heavier production need, a library that shapes natively
(e.g. mPDF) would be the next step.

**c) RTL page layout in the PDF.** Separately from glyph shaping, DomPDF also
**ignores `direction: rtl` (and the `dir="rtl"` attribute) for table cell order
and block positioning** — it always flows left-to-right. So in `pdf.blade.php`:

- the PDF body is set to `direction: ltr` on purpose, so DomPDF renders the
  shaper's already-visually-ordered glyphs verbatim instead of re-flipping them
  (two reordering passes would fight each other);
- columns and blocks are authored in **reversed source order** so they *appear*
  right-to-left — e.g. the description column ends up on the right and the totals
  box on the right — with `text-align` doing the rest.

> Note: this LTR-plus-manual-ordering trick is **only** for the DomPDF view. The
> web UI is naturally RTL (see below).

---

## 9. RTL handling

- **Web views:** the layout sets `<html lang="ar" dir="rtl">`; browsers handle
  bidi and cell mirroring natively, so no shaper is needed. Tailwind's `rtl:`
  variants and logical spacing utilities handle direction-sensitive styling, and
  theme tokens (`bg-royal-blue`, `text-royal-gold`, the Cairo font…) live in
  `resources/css/app.css` under `@theme`.
- **PDF view:** DomPDF has neither a shaping engine nor working RTL layout, so
  both are handled manually — `ArabicGlyphShaper` for glyph shaping/bidi (section
  8b) and reversed column order under `direction: ltr` for layout (section 8c).

---

## 10. Scope (assessment only)

Included: customers, invoices/quotations, line items, live + server-recomputed
totals, RTL Arabic UI, Arabic PDF export.