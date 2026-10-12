<?php

namespace App\Support;

/**
 * Registration-style page banners: session flash → list/settings mount() → &lt;x-alert&gt;.
 * Prefer this over Filament Notification toasts for Create / Update / Delete feedback.
 */
final class HrmsPageAlert
{
    public static function flash(string $type, string $message): void
    {
        $normalized = match ($type) {
            'danger' => 'error',
            default => $type,
        };

        session()->flash('alertType', $normalized);
        session()->flash('alertMessage', $message);
    }

    public static function success(string $message): void
    {
        self::flash('success', $message);
    }

    public static function error(string $message): void
    {
        self::flash('error', $message);
    }

    public static function warning(string $message): void
    {
        self::flash('warning', $message);
    }

    public static function info(string $message): void
    {
        self::flash('info', $message);
    }
}
