<?php

namespace App\Support;

use App\Exceptions\Bad;
use Closure;
use Illuminate\Support\Facades\DB as Database;

/**
 * Short names for the queries the books are built on. Every value is bound, never joined into the SQL.
 * Rows come back as arrays.
 */
final class Db
{
    public static function one(string $sql, mixed ...$values): ?array
    {
        $row = Database::selectOne($sql, $values, false);

        return $row === null ? null : (array) $row;
    }

    /** @return list<array<string, mixed>> */
    public static function all(string $sql, mixed ...$values): array
    {
        return array_map(fn ($row) => (array) $row, Database::select($sql, $values, false));
    }

    /** Returns how many rows changed. */
    public static function run(string $sql, mixed ...$values): int
    {
        return Database::affectingStatement($sql, $values);
    }

    /**
     * Runs the SQL of a migration. SQLite before 3.37, which many hosting servers still have, does not know STRICT tables;
     * there the tables are made without it. The keys, checks and triggers that guard the books are the same in both.
     */
    public static function script(string $sql): void
    {
        if (version_compare(Database::getServerVersion(), '3.37.0', '<')) {
            $sql = preg_replace('/\)\s*STRICT\s*;/', ');', $sql);
        }
        Database::unprepared($sql);
    }

    public static function insert(string $table, array $row): int
    {
        return Database::table($table)->insertGetId($row);
    }

    public static function update(string $table, int $id, array $row, ?int $company = null): int
    {
        return $row ? Database::table($table)->where('id', $id)->when($company, fn ($q) => $q->where('company_id', $company))->update($row) : 0;
    }

    /** Everything inside happens, or none of it does. */
    public static function tx(Closure $work): mixed
    {
        if (Database::transactionLevel()) {
            return $work();
        }

        return Database::transaction(function () use ($work) {
            // PHP before 8.4 cannot open SQLite with BEGIN IMMEDIATE. This changes nothing but takes the write lock first, so two people saving at once wait their turn.
            Database::delete('DELETE FROM sessions WHERE 0');

            return $work();
        });
    }

    /** Fetch a row that must exist inside this company, or answer 404. */
    public static function own(string $table, ?int $id, int $company, string $what = 'That record'): array
    {
        $row = $id === null ? null : Database::table($table)->where('id', $id)->where('company_id', $company)->first();

        return $row ? (array) $row : throw new Bad("$what was not found", 404);
    }

    public static function audit(Ctx $ctx, string $action, string|int|null $detail = null): void
    {
        self::insert('audit_log', ['company_id' => $ctx->co, 'user_id' => $ctx->uid, 'action' => $action, 'detail' => $detail === null ? null : mb_substr((string) $detail, 0, 500), 'ip' => $ctx->ip, 'at' => Clock::ms()]);
    }
}
