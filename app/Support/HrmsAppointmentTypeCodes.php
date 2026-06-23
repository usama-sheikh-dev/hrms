<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\HrmsEmployeeType;
use Illuminate\Support\Str;

final class HrmsAppointmentTypeCodes
{
    public static function fromName(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name, '_');
        $base = $base !== '' ? $base : 'appointment_type';
        $base = substr($base, 0, 24);
        $code = $base;
        $suffix = 2;

        while (self::codeExists($code, $ignoreId)) {
            $suffixPart = '_'.$suffix;
            $code = substr($base, 0, 30 - strlen($suffixPart)).$suffixPart;
            $suffix++;
        }

        return $code;
    }

    private static function codeExists(string $code, ?int $ignoreId): bool
    {
        return HrmsEmployeeType::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('code', $code)
            ->exists();
    }
}
