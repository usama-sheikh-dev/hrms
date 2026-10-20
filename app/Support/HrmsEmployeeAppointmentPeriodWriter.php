<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployee;
use App\Models\HrmsEmployeeExtension;

/**
 * @deprecated Use {@see HrmsEmployeeExtensionWriter}. Kept as an alias so older call sites keep working.
 */
final class HrmsEmployeeAppointmentPeriodWriter
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function recordInitialTerm(HrmsEmployee $employee, array $context = []): ?HrmsEmployeeExtension
    {
        return HrmsEmployeeExtensionWriter::recordInitialTerm($employee, $context);
    }

    public static function latestEndDate(HrmsEmployee $employee): ?string
    {
        return HrmsEmployeeExtensionWriter::latestEndDate($employee);
    }
}
