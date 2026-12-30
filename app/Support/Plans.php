<?php

namespace App\Support;

/** Plans, prices and what each one adds: resources/data/plans.json. */
final class Plans
{
    /** @return array<string, array> */
    public static function all(): array
    {
        return Data::get('plans')['plans'];
    }

    /** @return array<string, array{plan: string, label: string}> */
    public static function features(): array
    {
        return Data::get('plans')['features'];
    }

    public static function trialDays(): int
    {
        return Data::get('plans')['trial_days'];
    }

    public static function label(string $plan): string
    {
        return self::all()[$plan]['label'];
    }

    /** @return list<string> */
    public static function paid(): array
    {
        return array_values(array_diff(array_keys(self::all()), ['free']));
    }

    public static function has(string $plan, string $feature): bool
    {
        $rank = array_flip(array_keys(self::all()));

        return $rank[$plan] >= $rank[self::features()[$feature]['plan']];
    }

    /** @return list<string> the lines on a plan card */
    public static function includes(string $plan): array
    {
        return Data::get('plans')['includes'][$plan] ?? array_values(array_map(fn ($f) => $f['label'], array_filter(self::features(), fn ($f) => $f['plan'] === $plan)));
    }
}
