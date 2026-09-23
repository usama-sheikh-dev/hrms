<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsAttendanceExportStatus
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    public const FORMAT_XLSX = 'xlsx';

    public const FORMAT_PDF = 'pdf';

    public const FORMAT_PRINT = 'print';

    /**
     * @return array{status: string, message: string, filename: string, path: string, rows: int}|null
     */
    public static function get(int $userId): ?array
    {
        $value = Cache::get(self::key($userId));

        return is_array($value) ? $value : null;
    }

    /**
     * @param  array{status: string, message?: string, filename?: string, path?: string, rows?: int}  $payload
     */
    public static function put(int $userId, array $payload): void
    {
        $current = self::get($userId) ?? [];

        Cache::put(self::key($userId), [
            'status' => (string) ($payload['status'] ?? self::QUEUED),
            'message' => (string) ($payload['message'] ?? $current['message'] ?? ''),
            'filename' => (string) ($payload['filename'] ?? $current['filename'] ?? ''),
            'path' => (string) ($payload['path'] ?? $current['path'] ?? ''),
            'rows' => (int) ($payload['rows'] ?? $current['rows'] ?? 0),
        ], now()->addHours(2));
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

    public static function putDownload(int $userId, string $token, string $path, string $filename, string $format = self::FORMAT_XLSX): void
    {
        Cache::put(self::downloadKey($userId, $token), [
            'path' => $path,
            'filename' => $filename,
            'format' => $format,
        ], now()->addMinutes(10));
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
        $format = (string) ($value['format'] ?? self::FORMAT_XLSX);
        if ($path === '' || $filename === '') {
            return null;
        }

        return [
            'path' => $path,
            'filename' => $filename,
            'format' => $format,
        ];
    }

    public static function isBusy(int $userId): bool
    {
        $status = self::get($userId)['status'] ?? null;

        return in_array($status, [self::QUEUED, self::RUNNING], true);
    }

    public static function isReady(int $userId): bool
    {
        return (self::get($userId)['status'] ?? null) === self::DONE;
    }

    public static function isFailed(int $userId): bool
    {
        return (self::get($userId)['status'] ?? null) === self::FAILED;
    }

    private static function key(int $userId): string
    {
        return 'hrms-attendance-export-status:'.$userId;
    }

    private static function downloadKey(int $userId, string $token): string
    {
        return 'hrms-attendance-export-download:'.$userId.':'.$token;
    }
}
