<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** ANN-02: TAPBPA financial year runs 1 July to 30 June. */
class FinancialYear
{
    public static function today(): CarbonImmutable
    {
        $override = env('TAPBPA_TEST_DATE');
        if (is_string($override) && $override !== '') {
            return CarbonImmutable::parse($override);
        }

        return CarbonImmutable::now();
    }

    public static function forDate(?CarbonInterface $date = null): string
    {
        $d = $date ? CarbonImmutable::instance($date) : static::today();
        $startYear = $d->month >= 7 ? $d->year : $d->year - 1;

        return $startYear . '/' . ($startYear + 1);
    }

    public static function startOfYear(?CarbonInterface $date = null): CarbonImmutable
    {
        $d = $date ? CarbonImmutable::instance($date) : static::today();
        $startYear = $d->month >= 7 ? $d->year : $d->year - 1;

        return CarbonImmutable::create($startYear, 7, 1, 0, 0, 0);
    }
}
