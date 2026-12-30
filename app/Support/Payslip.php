<?php

namespace App\Support;

/**
 * Salary maths. The SSF shares and the yearly tax bands are in resources/data/tax.json: check them after every
 * budget speech and add a new year there.
 */
final class Payslip
{
    /** Bands for a fiscal year. A year not listed yet uses the newest one; years before the first are typed by hand. */
    private static function bands(int $fy): ?array
    {
        $all = Data::get('tax')['salary_tax_bands'];
        $years = array_filter(array_keys($all), fn ($y) => $y <= $fy);

        return $years ? $all[max($years)] : null;
    }

    /** Tax on a year's salary. $income is everything paid with the employer's SSF; $retirement is both SSF shares. */
    public static function yearlyTax(int $fy, int $income, int $retirement = 0, bool $ssf = false): int
    {
        $taxable = max(0, $income - ($ssf ? min($retirement, intdiv($income, 3), Data::get('tax')['ssf_deduction_cap']) : 0));
        $from = $tax = 0;
        foreach (self::bands($fy) ?? [] as $i => [$to, $bp]) {
            $part = max(0, min($taxable, $to ?? PHP_INT_MAX) - $from);
            if ($part && ! ($i === 0 && $ssf)) { // SSF members do not pay the first band, the Social Security Tax
                $tax += Calc::mulDiv($part, $bp, 10000);
            }
            $from = $to;
        }

        return $tax;
    }

    /**
     * One person's month.
     *
     * @param  array  $e  basic, allowance and ssf of the employee
     * @param  int  $days  days in the month
     * @param  int  $employed  days on the payroll
     * @param  int  $absent  unpaid half-days
     * @param  array  $year  months_left (this one included), months_missing, gross, basic and tax of earlier months this fiscal year
     */
    public static function make(array $e, int $fy, int $days, int $employed, int $absent, int $bonus, int $advance, ?int $tax, array $year): array
    {
        ['employee_bp' => $ours, 'employer_bp' => $theirs] = Data::get('tax')['ssf'];
        $units = max(0, $employed * 2 - $absent);
        $part = fn ($v) => Calc::mulDiv($v, $units, $days * 2);
        $basic = $part($e['basic']);
        $allowance = $part($e['allowance']);
        $gross = $basic + $allowance + $bonus;
        $ssf = (bool) $e['ssf'];
        $employee = $ssf ? Calc::mulDiv($basic, $ours, 10000) : 0;
        $employer = $ssf ? Calc::mulDiv($basic, $theirs, 10000) : 0;

        // Months not run in this app are taken to be at normal pay, already taxed at the same rate.
        $others = $year['months_missing'] + $year['months_left'] - 1;
        $allBasic = $year['basic'] + $basic + $e['basic'] * $others;
        $allGross = $year['gross'] + $gross + ($e['basic'] + $e['allowance']) * $others;
        $share = fn ($bp) => $ssf ? Calc::mulDiv($allBasic, $bp, 10000) : 0;
        $due = self::yearlyTax($fy, $allGross + $share($theirs), $share($ours + $theirs), $ssf);
        $auto = max(0, Calc::mulDiv(max(0, $due - $year['tax']), 1, $year['months_missing'] + $year['months_left']));
        $cut = $tax ?? $auto;

        return [
            'basic' => $basic, 'allowance' => $allowance, 'bonus' => $bonus, 'gross' => $gross, 'ssf_employee' => $employee, 'ssf_employer' => $employer,
            'tax' => $cut, 'tax_auto' => $auto, 'tax_manual' => $tax === null ? 0 : 1, 'advance' => $advance, 'net' => $gross - $employee - $cut - $advance,
        ];
    }
}
