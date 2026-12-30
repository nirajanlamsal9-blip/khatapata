<?php

namespace App\Support;

/** The lists in resources/data. The browser reads the same files, so a price or a rate is changed in one place. */
final class Data
{
    private static array $read = [];

    public static function get(string $name): array
    {
        return self::$read[$name] ??= json_decode(file_get_contents(resource_path("data/$name.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
