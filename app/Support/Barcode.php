<?php

namespace App\Support;

final class Barcode
{
    /** An EAN-13 for use inside one shop. 200 marks such codes, so it never clashes with a factory barcode. */
    public static function shop(int $id): string
    {
        $digits = '200'.str_pad((string) $id, 9, '0', STR_PAD_LEFT);
        $sum = 0;
        foreach (str_split($digits) as $i => $d) {
            $sum += (int) $d * ($i % 2 ? 3 : 1);
        }

        return $digits.(10 - $sum % 10) % 10;
    }
}
