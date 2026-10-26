<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use Illuminate\Database\Eloquent\Builder;

/**
 * Employees awaiting (re)posting — no active posting, or posting past its end date.
 */
final class HrmsEmployeePoolCriteria
{
    /**
     * @param  Builder<HrmsEmployee>  $query
     * @return Builder<HrmsEmployee>
     */
    public static function constrainQuery(Builder $query, ?string $asOfDate = null): Builder
    {
        return $query->withoutActivePosting($asOfDate);
    }

    /**
     * Why this employee appears in the pool (for list badges).
     * Expects {@see HrmsEmployee} with {@code postings_count} when available.
     */
    public static function reasonLabel(HrmsEmployee $employee): string
    {
        $count = $employee->postings_count ?? null;
        if ($count === null) {
            $count = $employee->relationLoaded('postings')
                ? $employee->postings->count()
                : $employee->postings()->count();
        }

        if ((int) $count === 0) {
            return __('No posting');
        }

        return __('Posting expired');
    }

    /**
     * Soft badge classes for the pool-reason chip.
     */
    public static function reasonBadgeClass(HrmsEmployee $employee): string
    {
        $count = $employee->postings_count ?? null;
        if ($count === null) {
            $count = $employee->relationLoaded('postings')
                ? $employee->postings->count()
                : $employee->postings()->count();
        }

        return (int) $count === 0
            ? 'bg-warning/10 text-warning'
            : 'bg-danger/10 text-danger';
    }
}
