<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsEmployeeProfileExportStatus
{
    public static function putDownload(int $userId, string $token, string $path, string $filename): void
    {
        Cache::put(self::downloadKey($userId, $token), [
            'path' => $path,
            'filename' => $filename,
        ], now()->addMinutes(15));
    }

    /**
     * @return array{path: string, filename: string}|null
     */
    public static function pullDownload(int $userId, string $token): ?array
    {
        $value = Cache::pull(self::downloadKey($userId, $token));
        if (! is_array($value)) {
            return null;
        }

        $path = (string) ($value['path'] ?? '');
        $filename = (string) ($value['filename'] ?? '');
        if ($path === '' || $filename === '') {
            return null;
        }

        return [
            'path' => $path,
            'filename' => $filename,
        ];
    }

    private static function downloadKey(int $userId, string $token): string
    {
        return 'hrms-employee-profile-export-download:'.$userId.':'.$token;
    }
}
