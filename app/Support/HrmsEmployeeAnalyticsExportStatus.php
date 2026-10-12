<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsEmployeeAnalyticsExportStatus
{
    public const FORMAT_CSV = 'csv';

    public const FORMAT_PDF = 'pdf';

    public const FORMAT_PRINT = 'print';

    public static function putDownload(int $userId, string $token, string $path, string $filename, string $format): void
    {
        Cache::put(self::downloadKey($userId, $token), [
            'path' => $path,
            'filename' => $filename,
            'format' => $format,
        ], now()->addMinutes(15));
    }

    /**
     * @return array{path: string, filename: string, format: string}|null
     */
    public static function pullDownload(int $userId, string $token): ?array
    {
        $key = self::downloadKey($userId, $token);
        $value = Cache::pull($key);

        if (! is_array($value)) {
            return null;
        }

        $path = (string) ($value['path'] ?? '');
        $filename = (string) ($value['filename'] ?? '');
        $format = (string) ($value['format'] ?? self::FORMAT_PDF);
        if ($path === '' || $filename === '') {
            return null;
        }

        return [
            'path' => $path,
            'filename' => $filename,
            'format' => $format,
        ];
    }

    private static function downloadKey(int $userId, string $token): string
    {
        return 'hrms-employee-analytics-export-download:'.$userId.':'.$token;
    }
}
