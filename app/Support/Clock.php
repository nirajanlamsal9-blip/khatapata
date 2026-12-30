<?php

namespace App\Support;

final class Clock
{
    /** Milliseconds since 1970, the way every time is stored. */
    public static function ms(): int
    {
        return (int) now()->getTimestampMs();
    }
}
