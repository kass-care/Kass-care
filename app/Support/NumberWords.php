<?php

namespace App\Support;

/** Quantities written in words on prescriptions, so "30" cannot become "80". */
class NumberWords
{
    public static function say(int $n): string
    {
        if (class_exists(\NumberFormatter::class)) {
            return (new \NumberFormatter('en', \NumberFormatter::SPELLOUT))->format($n);
        }
        $ones = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        if ($n < 20) {
            return $ones[$n];
        }
        if ($n < 100) {
            return $tens[intdiv($n, 10)] . ($n % 10 ? '-' . $ones[$n % 10] : '');
        }
        if ($n < 1000) {
            return $ones[intdiv($n, 100)] . ' hundred' . ($n % 100 ? ' ' . self::say($n % 100) : '');
        }

        return (string) $n;
    }
}
