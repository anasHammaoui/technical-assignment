<?php

namespace Tests\Unit;

use App\Support\ArabicGlyphShaper;
use PHPUnit\Framework\TestCase;

class ArabicGlyphShaperTest extends TestCase
{
    private ArabicGlyphShaper $shaper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shaper = new ArabicGlyphShaper;
    }

    public function test_it_leaves_latin_and_numbers_untouched(): void
    {
        $this->assertSame('INV-2026-0001', $this->shaper->shape('INV-2026-0001'));
        $this->assertSame('demo@example.com', $this->shaper->shape('demo@example.com'));
        $this->assertSame('1,402.00', $this->shaper->shape('1,402.00'));
    }

    public function test_it_joins_letters_into_presentation_forms_and_reverses_for_rtl(): void
    {
        // ب (initial) + ا (final), then reversed for display => [alef-final, beh-initial]
        $expected = mb_chr(0xFE8E).mb_chr(0xFE91);

        $this->assertSame($expected, $this->shaper->shape('با'));
    }

    public function test_it_resolves_the_lam_alef_ligature(): void
    {
        // لا collapses to a single isolated lam-alef ligature glyph.
        $this->assertSame(mb_chr(0xFEFB), $this->shaper->shape('لا'));
    }

    public function test_it_produces_only_presentation_form_glyphs_for_arabic_words(): void
    {
        $shaped = $this->shaper->shape('عرض');

        // Every emitted codepoint should sit in the Arabic Presentation Forms-B
        // block (FE70–FEFF) — i.e. nothing left in its raw logical form.
        foreach (mb_str_split($shaped) as $char) {
            $code = mb_ord($char);
            $this->assertGreaterThanOrEqual(0xFE70, $code);
            $this->assertLessThanOrEqual(0xFEFF, $code);
        }
    }

    public function test_it_keeps_embedded_latin_runs_readable_within_arabic(): void
    {
        // The email must remain left-to-right even when wrapped by Arabic.
        $this->assertStringContainsString('demo1@example.com', $this->shaper->shape('البريد demo1@example.com'));
    }
}
