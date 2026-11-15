<?php

declare(strict_types=1);

namespace App\Services\Leads;

use Illuminate\Support\Facades\DB;

/**
 * 8.5: SS-L-YYYY-NNNNN, one sequence shared by leads and submissions, restarting every year (Asia/Karachi).
 * The counter row is locked for the increment, so concurrent submissions never share a number.
 */
final class LeadReference
{
    public static function next(): string
    {
        $year = (int) now()->format('Y');

        $value = DB::transaction(function () use ($year): int {
            $row = DB::table('lead_reference_counters')->where('year', $year)->lockForUpdate()->first();
            if ($row === null) {
                DB::table('lead_reference_counters')->insertOrIgnore(['year' => $year, 'last_value' => 0]);
                $row = DB::table('lead_reference_counters')->where('year', $year)->lockForUpdate()->first();
            }
            $next = (int) $row->last_value + 1;
            DB::table('lead_reference_counters')->where('year', $year)->update(['last_value' => $next]);

            return $next;
        });

        return sprintf('%s-%d-%05d', (string) config('ss.leads.reference_prefix', 'SS-L'), $year, $value);
    }

    public static function pattern(): string
    {
        return '/^'.preg_quote((string) config('ss.leads.reference_prefix', 'SS-L'), '/').'-\d{4}-\d{5,}$/';
    }
}
