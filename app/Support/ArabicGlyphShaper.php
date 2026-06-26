<?php

namespace App\Support;

/**
 * Minimal Arabic text shaper for DomPDF output.
 *
 * DomPDF renders glyphs strictly left-to-right and performs NO Arabic shaping
 * (joining letters into their initial/medial/final forms) and NO bidirectional
 * reordering. Feeding it raw logical-order Arabic therefore produces
 * disconnected, mirror-ordered text — even with an Arabic font embedded.
 *
 * This helper bridges that gap WITHOUT pulling in an external dependency
 * (the assessment scope forbids extra packages):
 *   1. Each Arabic letter is mapped to the correct Unicode presentation form
 *      (isolated / initial / medial / final) based on its neighbours, with the
 *      lam-alef ligatures handled explicitly.
 *   2. The line is then visually reordered (a pragmatic bidi pass): the whole
 *      string is reversed for RTL, then runs of Latin text / numbers are
 *      flipped back so they stay readable.
 *
 * It targets the document text used in this module (printable letters, digits,
 * common punctuation). Tashkeel/diacritics are intentionally out of scope.
 */
class ArabicGlyphShaper
{
    /**
     * base codepoint => [isolated, final, initial, medial] presentation forms.
     * Right-joining-only letters repeat isolated/final in the initial/medial slots.
     *
     * @var array<int, array{0: int, 1: int, 2: int, 3: int}>
     */
    private const FORMS = [
        0x0621 => [0xFE80, 0xFE80, 0xFE80, 0xFE80], // ء hamza (non-joining)
        0x0622 => [0xFE81, 0xFE82, 0xFE81, 0xFE82], // آ
        0x0623 => [0xFE83, 0xFE84, 0xFE83, 0xFE84], // أ
        0x0624 => [0xFE85, 0xFE86, 0xFE85, 0xFE86], // ؤ
        0x0625 => [0xFE87, 0xFE88, 0xFE87, 0xFE88], // إ
        0x0626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C], // ئ
        0x0627 => [0xFE8D, 0xFE8E, 0xFE8D, 0xFE8E], // ا
        0x0628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92], // ب
        0x0629 => [0xFE93, 0xFE94, 0xFE93, 0xFE94], // ة
        0x062A => [0xFE95, 0xFE96, 0xFE97, 0xFE98], // ت
        0x062B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C], // ث
        0x062C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0], // ج
        0x062D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4], // ح
        0x062E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8], // خ
        0x062F => [0xFEA9, 0xFEAA, 0xFEA9, 0xFEAA], // د
        0x0630 => [0xFEAB, 0xFEAC, 0xFEAB, 0xFEAC], // ذ
        0x0631 => [0xFEAD, 0xFEAE, 0xFEAD, 0xFEAE], // ر
        0x0632 => [0xFEAF, 0xFEB0, 0xFEAF, 0xFEB0], // ز
        0x0633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4], // س
        0x0634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8], // ش
        0x0635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC], // ص
        0x0636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0], // ض
        0x0637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4], // ط
        0x0638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8], // ظ
        0x0639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC], // ع
        0x063A => [0xFECD, 0xFECE, 0xFECF, 0xFED0], // غ
        0x0641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4], // ف
        0x0642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8], // ق
        0x0643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC], // ك
        0x0644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0], // ل
        0x0645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4], // م
        0x0646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8], // ن
        0x0647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC], // ه
        0x0648 => [0xFEED, 0xFEEE, 0xFEED, 0xFEEE], // و
        0x0649 => [0xFEEF, 0xFEF0, 0xFEEF, 0xFEF0], // ى
        0x064A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4], // ي
    ];

    /**
     * Letters that connect to the FOLLOWING letter (have initial/medial forms).
     * Everything else only connects to the preceding letter.
     *
     * @var list<int>
     */
    private const DUAL_JOINING = [
        0x0626, 0x0628, 0x062A, 0x062B, 0x062C, 0x062D, 0x062E, 0x0633, 0x0634,
        0x0635, 0x0636, 0x0637, 0x0638, 0x0639, 0x063A, 0x0641, 0x0642, 0x0643,
        0x0644, 0x0645, 0x0646, 0x0647, 0x064A,
    ];

    /**
     * lam + alef-variant => [isolated ligature, final ligature].
     *
     * @var array<int, array{0: int, 1: int}>
     */
    private const LAM_ALEF = [
        0x0622 => [0xFEF5, 0xFEF6], // لآ
        0x0623 => [0xFEF7, 0xFEF8], // لأ
        0x0625 => [0xFEF9, 0xFEFA], // لإ
        0x0627 => [0xFEFB, 0xFEFC], // لا
    ];

    /**
     * Shape and visually reorder a (possibly multi-line) Arabic string for DomPDF.
     */
    public function shape(string $text): string
    {
        return implode("\n", array_map(
            fn (string $line): string => $this->shapeLine($line),
            explode("\n", $text),
        ));
    }

    private function shapeLine(string $line): string
    {
        /** @var list<int> $codepoints */
        $codepoints = array_map('mb_ord', mb_str_split($line));
        $shaped = $this->applyPresentationForms($codepoints);

        return $this->reorderForDisplay($shaped);
    }

    /**
     * @param  list<int>  $cp
     * @return list<int>
     */
    private function applyPresentationForms(array $cp): array
    {
        $out = [];
        $count = count($cp);

        for ($i = 0; $i < $count; $i++) {
            $current = $cp[$i];

            // lam-alef ligature: consume both characters.
            if ($current === 0x0644 && isset($cp[$i + 1], self::LAM_ALEF[$cp[$i + 1]])) {
                $connectsPrev = $this->joinsToPrev($cp, $i);
                $out[] = self::LAM_ALEF[$cp[$i + 1]][$connectsPrev ? 1 : 0];
                $i++;

                continue;
            }

            if (! isset(self::FORMS[$current])) {
                $out[] = $current;

                continue;
            }

            $connectsPrev = $this->joinsToPrev($cp, $i);
            $connectsNext = $this->joinsToNext($cp, $i);

            $form = match (true) {
                $connectsPrev && $connectsNext => 3, // medial
                $connectsPrev => 1,                  // final
                $connectsNext => 2,                  // initial
                default => 0,                        // isolated
            };

            $out[] = self::FORMS[$current][$form];
        }

        return $out;
    }

    /**
     * Does the letter at $i connect to the preceding letter?
     *
     * @param  list<int>  $cp
     */
    private function joinsToPrev(array $cp, int $i): bool
    {
        if ($cp[$i] === 0x0621) {
            return false; // hamza never joins
        }

        $prev = $cp[$i - 1] ?? null;

        return $prev !== null && in_array($prev, self::DUAL_JOINING, true);
    }

    /**
     * Does the letter at $i connect to the following letter?
     *
     * @param  list<int>  $cp
     */
    private function joinsToNext(array $cp, int $i): bool
    {
        if (! in_array($cp[$i], self::DUAL_JOINING, true)) {
            return false;
        }

        $next = $cp[$i + 1] ?? null;

        return $next !== null && (isset(self::FORMS[$next]) && $next !== 0x0621);
    }

    /**
     * Reverse the line for RTL display, then flip Latin/number runs back so
     * they remain readable.
     *
     * @param  list<int>  $cp
     */
    private function reorderForDisplay(array $cp): string
    {
        $reversed = array_reverse($cp);

        // Re-reverse maximal runs of left-to-right characters (ASCII letters,
        // digits, common symbols, and Arabic-Indic digits).
        $result = [];
        $run = [];

        $flushRun = function () use (&$run, &$result): void {
            if ($run !== []) {
                array_push($result, ...array_reverse($run));
                $run = [];
            }
        };

        foreach ($reversed as $code) {
            if ($this->isLeftToRight($code)) {
                $run[] = $code;
            } else {
                $flushRun();
                $result[] = $code;
            }
        }
        $flushRun();

        return implode('', array_map('mb_chr', $result));
    }

    private function isLeftToRight(int $code): bool
    {
        // NOTE: ':' is deliberately excluded. As a neutral it must stay next to
        // the Arabic label (e.g. "الاسم: قيمة"); treating it as LTR would group
        // it with the value run and push it to the wrong end of the line.
        return ($code >= 0x30 && $code <= 0x39)   // 0-9
            || ($code >= 0x41 && $code <= 0x5A)   // A-Z
            || ($code >= 0x61 && $code <= 0x7A)   // a-z
            || ($code >= 0x0660 && $code <= 0x0669) // Arabic-Indic digits
            || in_array($code, [0x20, 0x2E, 0x2C, 0x40, 0x5F, 0x2B, 0x2D, 0x2F], true); // space . , @ _ + - /
    }
}
