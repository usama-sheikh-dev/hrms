<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;

final class HrmsAttendanceImportStatus
{
    public const QUEUED = 'queued';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const FAILED = 'failed';

    /**
     * @return array{status: string, imported: int, errors: list<string>, message: string, filename: string}|null
     */
    public static function get(int $userId): ?array
    {
        $value = Cache::get(self::key($userId));

        return is_array($value) ? $value : null;
    }

    /**
     * @param  array{status: string, imported?: int, errors?: list<string>, message?: string, filename?: string}  $payload
     */
    public static function put(int $userId, array $payload): void
    {
        $current = self::get($userId) ?? [];

        Cache::put(self::key($userId), [
            'status' => (string) ($payload['status'] ?? self::QUEUED),
            'imported' => (int) ($payload['imported'] ?? $current['imported'] ?? 0),
            'errors' => array_values($payload['errors'] ?? $current['errors'] ?? []),
            'message' => (string) ($payload['message'] ?? $current['message'] ?? ''),
            'filename' => (string) ($payload['filename'] ?? $current['filename'] ?? ''),
        ], now()->addHours(2));
    }

    public static function forget(int $userId): void
    {
        Cache::forget(self::key($userId));
    }

    public static function isBusy(int $userId): bool
    {
        $status = self::get($userId)['status'] ?? null;

        return in_array($status, [self::QUEUED, self::RUNNING], true);
    }

    private static function key(int $userId): string
    {
        return 'hrms-attendance-import-status:'.$userId;
    }
}
