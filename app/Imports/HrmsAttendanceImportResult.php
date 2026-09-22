<?php

declare(strict_types=1);

namespace App\Imports;

final class HrmsAttendanceImportResult
{
    public int $imported = 0;

    /** format|incomplete|invalid|empty */
    public string $errorKind = '';

    /** @var list<string> */
    public array $errors = [];
}
