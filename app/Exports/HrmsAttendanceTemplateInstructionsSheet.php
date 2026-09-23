<?php

declare(strict_types=1);

namespace App\Exports;

use App\Support\HrmsAttendanceStatuses;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

final class HrmsAttendanceTemplateInstructionsSheet implements FromArray, WithTitle
{
    public function title(): string
    {
        return 'Instructions';
    }

    /**
     * @return list<string>
     */
    public static function instructionLines(): array
    {
        $rows = (new self)->array();

        return collect($rows)
            ->map(fn (array $row): string => trim((string) ($row[0] ?? '')))
            ->filter(fn (string $line): bool => $line !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        return [
            ['HRMS attendance import'],
            [''],
            ['Use the same column headers as the official attendance export: Name, Title, Wing, Date, In, Out, Status.'],
            ['Name — required.'],
            ['Title — required (designation / post title).'],
            ['Wing — required (e.g. Accreditation & Certification).'],
            ['Date — required. Use DD/MM/YYYY or a normal Excel date cell. Future dates are not allowed.'],
            ['In, Out — optional. 12-hour (e.g. 8:29:25 AM) or 24-hour, or Excel time cells.'],
            ['Status — required. One of: '.implode(', ', HrmsAttendanceStatuses::names()).'.'],
            [''],
            ['Re-importing the same Name + Date + Wing updates the existing row.'],
        ];
    }
}
