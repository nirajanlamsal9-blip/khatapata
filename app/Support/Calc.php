<?php

namespace App\Support;

use App\Exceptions\Bad;

/**
 * Every amount is an integer number of paisa; every quantity is an integer number of thousandths.
 * No floating point touches money. resources/js/shared/calc.js is the same thing for live totals on
 * screen; the figures that are saved come from here.
 */
final class Calc
{
    /** The largest whole number the browser can hold exactly. */
    private const LARGEST = 9_007_199_254_740_991;

    /** Round-half-up of a*b/c, exact even when a*b does not fit in 64 bits. */
    public static function mulDiv(int $a, int $b, int $c): int
    {
        [$q, $rest] = self::divide(abs($a), abs($b), $c);
        if ($rest >= $c - $rest) {
            $q++;
        }
        if ($q > self::LARGEST) {
            throw new Bad('That number is too large');
        }

        return ($a < 0) !== ($b < 0) ? -$q : $q;
    }

    /**
     * a*b/c for numbers that are not negative.
     *
     * @return array{0: int|float, 1: int} the whole part (a float when it is far too large) and what is left
     */
    private static function divide(int $a, int $b, int $c): array
    {
        $product = $a * $b;
        if (is_int($product)) {
            return [intdiv($product, $c), $product % $c];
        }
        // long division, one bit of $b at a time
        $whole = intdiv($a, $c);
        $part = $a % $c;
        $q = $rest = 0;
        for ($bit = 62; $bit >= 0; $bit--) {
            $rest *= 2;
            $q *= 2;
            if ($rest >= $c) {
                $rest -= $c;
                $q++;
            }
            if (($b >> $bit) & 1) {
                $rest += $part;
                $q += $whole;
                if ($rest >= $c) {
                    $rest -= $c;
                    $q++;
                }
            }
        }

        return [$q, $rest];
    }

    /**
     * Split $total across $weights so the parts sum exactly to $total.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    public static function allocate(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        if (! $sum) {
            return array_map(fn () => 0, $weights);
        }
        $parts = array_map(fn ($w) => ($total <=> 0) * self::divide(abs($total), $w, $sum)[0], $weights);
        $left = $total - array_sum($parts);
        $order = array_keys($weights);
        usort($order, fn ($a, $b) => $weights[$b] <=> $weights[$a]);
        for ($i = 0; $left !== 0; $i = ($i + 1) % count($order)) {
            if (! $weights[$order[$i]]) {
                continue;
            }
            $step = $left <=> 0;
            $parts[$order[$i]] += $step;
            $left -= $step;
        }

        return $parts;
    }

    /** Basis points of a VAT code: 1300 for V13. */
    public static function vat(string $code): int
    {
        return Data::get('tax')['codes'][$code]['bp'];
    }

    /**
     * @param  list<array>  $lines  each with qty (thousandths), rate (paisa), disc_bp and tax
     * @param  int  $discount  whole-document discount in paisa, taken before VAT
     * @param  bool  $inclusive  rates already contain VAT
     */
    public static function document(array $lines, int $discount = 0, bool $inclusive = false, int $tds_bp = 0): array
    {
        $entered = array_map(function ($l) {
            $gross = self::mulDiv($l['qty'], $l['rate'], 1000);

            return $gross - self::mulDiv($gross, $l['disc_bp'] ?? 0, 10000);
        }, $lines);
        $subtotal = array_sum($entered);
        $cut = self::allocate($discount, $entered);
        $after = array_map(fn ($e, $c) => $e - $c, $entered, $cut);
        $net = $after;
        $vat = array_map(fn () => 0, $lines);
        foreach (array_keys(Data::get('tax')['codes']) as $code) {
            $bp = self::vat($code);
            $at = array_keys(array_filter($lines, fn ($l) => $l['tax'] === $code));
            if (! $bp || ! $at) {
                continue;
            }
            $weights = array_map(fn ($i) => $after[$i], $at);
            $base = array_sum($weights);
            $taxable = $inclusive ? self::mulDiv($base, 10000, 10000 + $bp) : $base;
            $tax = $inclusive ? $base - $taxable : self::mulDiv($base, $bp, 10000);
            $nets = self::allocate($taxable, $weights);
            $vats = self::allocate($tax, $weights);
            foreach ($at as $k => $i) {
                $net[$i] = $nets[$k];
                $vat[$i] = $vats[$k];
            }
        }
        foreach ($lines as $i => $l) {
            $lines[$i] = [...$l, 'entered' => $entered[$i], 'net' => $net[$i], 'vat' => $vat[$i]];
        }
        $netTotal = array_sum($net);
        $vatTotal = array_sum($vat);

        return [
            'lines' => $lines, 'subtotal' => $subtotal, 'discount' => $discount, 'net' => $netTotal, ...self::kinds($lines),
            'vat' => $vatTotal, 'tds' => self::mulDiv($netTotal, $tds_bp, 10000), 'total' => $netTotal + $vatTotal,
        ];
    }

    /** What part of the net is taxable, exempt and zero rated. */
    public static function kinds(array $lines): array
    {
        $pick = fn ($ok) => array_sum(array_map(fn ($l) => $ok($l['tax']) ? $l['net'] : 0, $lines));

        return ['taxable' => $pick(fn ($t) => self::vat($t) > 0), 'exempt' => $pick(fn ($t) => $t === 'EX'), 'zero' => $pick(fn ($t) => $t === 'Z0')];
    }

    /** 1234567 paisa or thousandths as "12,345.67", grouped the Nepali way. */
    public static function show(int|float $n, int $digits = 3): string
    {
        $n = round($n, $digits);
        [$whole, $part] = explode('.', number_format(abs($n), $digits, '.', ''));
        $tail = substr($whole, -3);
        $head = substr($whole, 0, -3);
        $part = rtrim($part, '0');

        return ($n < 0 ? '-' : '').($head === '' ? '' : preg_replace('/\B(?=(\d\d)+$)/', ',', $head).',').$tail.($part === '' ? '' : ".$part");
    }
}
