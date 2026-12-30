<?php

namespace App\Support;

/** Two kinds of permission that sit beside the roles: which reports a role may open, and which features a business has. */
final class Access
{
    /** @return array<string, array{0: string, 1: string, 2: list<string>}> */
    public static function groups(): array
    {
        return Data::get('access')['report_groups'];
    }

    public static function groupOf(string $report): ?string
    {
        foreach (self::groups() as $group => [, , $keys]) {
            if (in_array($report, $keys, true)) {
                return $group;
            }
        }

        return null;
    }

    /**
     * Roles whose reports the owner can limit.
     *
     * @return list<string>
     */
    public static function limited(): array
    {
        return Data::get('access')['limited'];
    }

    /** @return list<string> the report groups a role may open; $saved is the owner's choice as JSON */
    public static function reportsFor(string $role, ?string $saved): array
    {
        if (in_array($role, ['owner', 'admin'], true)) {
            return array_keys(self::groups());
        }
        if (! in_array($role, self::limited(), true)) {
            return [];
        }
        $mine = json_decode($saved ?? '', true)[$role] ?? null;

        return is_array($mine) ? array_values(array_filter($mine, fn ($g) => isset(self::groups()[$g]))) : Data::get('access')['reports_at_first'];
    }

    /** @return array<string, bool> the super admin's choices for one business: {"pos": false} takes it away, true gives it */
    public static function choices(?string $json): array
    {
        return json_decode($json ?? '', true) ?? [];
    }

    /** @return list<string> features a new business starts without, going by its kind */
    public static function startWithout(?string $industry): array
    {
        if (! $industry) {
            return [];
        }
        $kinds = Data::get('access')['kinds'];

        return array_keys(array_filter([
            'production' => ! in_array($industry, $kinds['makes'], true),
            'pos' => ! in_array($industry, $kinds['sells'], true),
            'warehouses' => in_array($industry, $kinds['no_stores'], true),
        ]));
    }
}
