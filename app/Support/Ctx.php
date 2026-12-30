<?php

namespace App\Support;

/** Who is doing something, in which company, and from where. Every service takes one. */
final class Ctx
{
    /** @param list<string> $reports the report groups this person may open */
    public function __construct(
        public ?int $co = null,
        public ?int $uid = null,
        public ?string $ip = null,
        public string $role = '',
        public array $reports = [],
    ) {}

    public function can(string $capability): bool
    {
        return Permissions::can($this->role, $capability);
    }

    public function with(int $company): self
    {
        $copy = clone $this;
        $copy->co = $company;

        return $copy;
    }
}
