<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsEmployeeProfileExportStatus
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    /**
     * @return array{status: string, message: string, filename: string, path: string, employeeId: int}|null
     */
    public static function get(int $userId): ?array
    {
        $value = Cache::get(self::key($userId));

        return is_array($value) ? $value : null;
    }

    /**
     * @param  array{status: string, message?: string, filename?: string, path?: string, employeeId?: int}  $payload
     */
    public static function put(int $userId, array $payload): void
    {
        $current = self::get($userId) ?? [];

        Cache::put(self::key($userId), [
            'status' => (string) ($payload['status'] ?? self::QUEUED),
            'message' => (string) ($payload['message'] ?? $current['message'] ?? ''),
            'filename' => (string) ($payload['filename'] ?? $current['filename'] ?? ''),
            'path' => (string) ($payload['path'] ?? $current['path'] ?? ''),
            'employeeId' => (int) ($payload['employeeId'] ?? $current['employeeId'] ?? 0),
        ], now()->addHours(2));
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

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

    public static function isBusy(int $userId): bool
    {
        $status = self::get($userId)['status'] ?? null;

        return in_array($status, [self::QUEUED, self::RUNNING], true);
    }

    public static function isReady(int $userId): bool
    {
        return (self::get($userId)['status'] ?? null) === self::DONE;
    }

    private static function key(int $userId): string
    {
        return 'hrms-employee-profile-export-status:'.$userId;
    }

    private static function downloadKey(int $userId, string $token): string
    {
        return 'hrms-employee-profile-export-download:'.$userId.':'.$token;
    }
}
