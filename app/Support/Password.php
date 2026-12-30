<?php

namespace App\Support;

use App\Exceptions\Bad;

/** What a new password must have. The sign-up form ticks the same rules off while you type (shared/password.js). */
final class Password
{
    private const RULES = [
        'at least 10 characters' => '/^.{10,}$/us', 'a small letter (a to z)' => '/[a-z]/', 'a capital letter (A to Z)' => '/[A-Z]/',
        'a number (0 to 9)' => '/\d/', 'a symbol, such as @ # ! -' => '/[^A-Za-z0-9\s]/',
    ];

    private const COMMON = '/^(.)\1+$|password|qwerty|12345|admin|letmein|welcome|iloveyou|khatapata|nepal123|abc123/i';

    public static function check(string $password, ?string ...$personal): void
    {
        $lacks = array_keys(array_filter(self::RULES, fn ($rule) => ! preg_match($rule, $password)));
        if ($lacks) {
            throw new Bad('The password still needs: '.implode('; ', $lacks));
        }
        if (preg_match(self::COMMON, $password) || count(array_unique(mb_str_split($password))) < 5) {
            throw new Bad('That password is too easy to guess. Leave out common words and rows of numbers');
        }
        foreach ($personal as $text) {
            foreach (preg_split('/[^a-z0-9]+/', strtolower($text ?? '')) as $bit) {
                if (strlen($bit) > 3 && str_contains(strtolower($password), $bit)) {
                    throw new Bad('Leave your name and email out of the password');
                }
            }
        }
    }
}
