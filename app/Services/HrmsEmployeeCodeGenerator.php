<?php

declare(strict_types=1);

namespace App\Services;

final class HrmsEmployeeCodeGenerator
{
    public static function next(): string
    {
        return HrmsCodeGenerator::next('EMP', 'hrms_employees', 'employeeCode');
    }
}
