<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class HrmsEmployeeCodeGenerator
{
    public static function next(): string
    {
        return DB::transaction(function (): string {
            $max = (int) DB::table('hrms_employees')
                ->where('employee_code', 'like', 'EMP-%')
                ->selectRaw('MAX(CAST(SUBSTRING(employee_code, 5) AS UNSIGNED)) as max_num')
                ->value('max_num');

            $next = $max + 1;

            return 'EMP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }
}
