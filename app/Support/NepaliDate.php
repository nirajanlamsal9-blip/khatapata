<?php

namespace App\Support;

use RangeException;

/**
 * Bikram Sambat and AD. Dates travel as text (YYYY-MM-DD); AD is what gets stored, BS is worked out.
 * The month lengths are in resources/data/calendar.json. From BS 2085 on they are predictions until the
 * official patro is published; correct them there.
 */
final class NepaliDate
{
    public const MIN_BS = 2000;

    public const MONTHS = ['Baisakh', 'Jestha', 'Ashadh', 'Shrawan', 'Bhadra', 'Ashwin', 'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra'];

    /** 2000-01-01 BS, as days since 1970 */
    private const EPOCH = -9759;

    private static ?array $table = null;

    /** @var list<int> days before each BS year */
    private static array $starts = [0];

    /** @return list<list<int>> days in each month, year by year */
    private static function table(): array
    {
        if (self::$table === null) {
            self::$table = array_map(fn ($row) => array_map(fn ($d) => 29 + (int) $d, str_split($row)), Data::get('calendar')['months']);
            foreach (self::$table as $i => $months) {
                self::$starts[$i + 1] = self::$starts[$i] + array_sum($months);
            }
        }

        return self::$table;
    }

    private static function days(string $ad): int
    {
        return intdiv(strtotime($ad.' 00:00:00 UTC'), 86400);
    }

    private static function fromDays(int $days): string
    {
        return gmdate('Y-m-d', $days * 86400);
    }

    public static function iso(int $y, int $m, int $d): string
    {
        return sprintf('%d-%02d-%02d', $y, $m, $d);
    }

    /** @return list<int> */
    public static function parts(string $date): array
    {
        return array_map(intval(...), explode('-', $date));
    }

    public static function daysInMonth(int $y, int $m): int
    {
        return self::table()[$y - self::MIN_BS][$m - 1] ?? throw new RangeException('BS date out of range');
    }

    /** True for a real AD date that the table can also say in BS. */
    public static function isValidAd(mixed $s): bool
    {
        if (! is_string($s) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s)) {
            return false;
        }
        [$y, $m, $d] = self::parts($s);
        if (! checkdate($m, $d, max($y, 1)) || $y < 1) {
            return false;
        }
        self::table();
        $n = self::days($s) - self::EPOCH;

        return $n >= 0 && $n < end(self::$starts);
    }

    public static function isValidBs(mixed $s): bool
    {
        if (! is_string($s) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s)) {
            return false;
        }
        [$y, $m, $d] = self::parts($s);
        $days = self::table()[$y - self::MIN_BS][$m - 1] ?? 0;

        return $d >= 1 && $d <= $days;
    }

    public static function toBs(string $ad): string
    {
        if (! self::isValidAd($ad)) {
            throw new RangeException("Date out of range: $ad");
        }
        $table = self::table();
        $n = self::days($ad) - self::EPOCH;
        $i = min((int) ($n / 365.25), count($table) - 1);
        while (self::$starts[$i] > $n) {
            $i--;
        }
        while (self::$starts[$i + 1] <= $n) {
            $i++;
        }
        $n -= self::$starts[$i];
        $month = 0;
        while ($n >= $table[$i][$month]) {
            $n -= $table[$i][$month++];
        }

        return self::iso(self::MIN_BS + $i, $month + 1, $n + 1);
    }

    public static function toAd(string $bs): string
    {
        if (! self::isValidBs($bs)) {
            throw new RangeException("Date out of range: $bs");
        }
        [$y, $m, $d] = self::parts($bs);
        $i = $y - self::MIN_BS;

        return self::fromDays(self::EPOCH + self::$starts[$i] + array_sum(array_slice(self::table()[$i], 0, $m - 1)) + $d - 1);
    }

    public static function addDays(string $ad, int $n): string
    {
        return self::fromDays(self::days($ad) + $n);
    }

    public static function diffDays(string $a, string $b): int
    {
        return self::days($a) - self::days($b);
    }

    /** Today's date in Nepal, whatever the server's clock zone is. */
    public static function today(): string
    {
        return gmdate('Y-m-d', intdiv(Clock::ms(), 1000) + 345 * 60);
    }

    /** @return array{start: string, end: string} */
    public static function monthRange(int $y, int $m): array
    {
        return ['start' => self::toAd(self::iso($y, $m, 1)), 'end' => self::toAd(self::iso($y, $m, self::daysInMonth($y, $m)))];
    }

    /** Nepal's fiscal year runs 1 Shrawan to the end of Ashadh. */
    public static function fiscalYear(string $ad): array
    {
        [$y, $m] = self::parts(self::toBs($ad));

        return self::fiscalYearOf($m >= 4 ? $y : $y - 1);
    }

    /** @return array{startYear: int, label: string, start: string, end: string} */
    public static function fiscalYearOf(int $s): array
    {
        return ['startYear' => $s, 'label' => sprintf('%d/%02d', $s, ($s + 1) % 100), 'start' => self::toAd(self::iso($s, 4, 1)), 'end' => self::monthRange($s + 1, 3)['end']];
    }

    /**
     * The twelve BS months of the fiscal year that starts in BS year $s.
     *
     * @return list<array{key: string, label: string, start: string, end: string}>
     */
    public static function fiscalMonths(int $s): array
    {
        return array_map(function ($i) use ($s) {
            $y = $i < 9 ? $s : $s + 1;
            $m = ($i + 3) % 12 + 1;

            return ['key' => sprintf('%d-%02d', $y, $m), 'label' => self::MONTHS[$m - 1], ...self::monthRange($y, $m)];
        }, range(0, 11));
    }
}
