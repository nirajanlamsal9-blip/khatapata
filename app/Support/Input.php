<?php

namespace App\Support;

final class Input
{
    /**
     * Keeps only the fields that are named, each checked. The first problem stops the request with a Bad.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, Field>  $fields
     * @return array<string, mixed>
     */
    public static function check(array $data, array $fields): array
    {
        $out = [];
        foreach ($fields as $name => $field) {
            $out[$name] = $field->read($name, $data[$name] ?? null);
        }

        return $out;
    }

    /** SQLite keeps yes and no as 1 and 0. */
    public static function row(array $values): array
    {
        return array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $values);
    }
}
