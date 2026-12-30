<?php

namespace App\Support;

/** What each role may do. The table is resources/data/roles.json. */
final class Permissions
{
    public static function can(string $role, string $capability): bool
    {
        return in_array($capability, Data::get('roles')['can'][$role] ?? [], true);
    }

    /** @return list<string> */
    public static function roles(): array
    {
        return array_keys(Data::get('roles')['roles']);
    }

    public static function label(string $role): string
    {
        return Data::get('roles')['roles'][$role]['label'];
    }
}
