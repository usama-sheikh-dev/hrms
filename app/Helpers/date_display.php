<?php

use Carbon\Carbon;
use Carbon\CarbonInterface;

if (! function_exists('display_date')) {
    /**
     * Format a date for user-facing display (default: dd-mm-yyyy).
     */
    function display_date(mixed $value, string $fallback = '—'): string
    {
        $carbon = parse_display_datetime($value);

        if ($carbon === null) {
            return $fallback;
        }

        return $carbon->format(config('app.date_format', 'd-m-Y'));
    }
}

if (! function_exists('display_datetime')) {
    /**
     * Format a date-time for user-facing display (default: dd-mm-yyyy hh:mm AM/PM).
     */
    function display_datetime(mixed $value, string $fallback = '—'): string
    {
        $carbon = parse_display_datetime($value);

        if ($carbon === null) {
            return $fallback;
        }

        return $carbon->format(config('app.datetime_format', 'd-m-Y h:i A'));
    }
}

if (! function_exists('display_time')) {
    /**
     * Format a time for user-facing display (default: hh:mm AM/PM).
     */
    function display_time(mixed $value, string $fallback = '—'): string
    {
        $carbon = parse_display_datetime($value);

        if ($carbon === null) {
            return $fallback;
        }

        return $carbon->format(config('app.time_format', 'h:i A'));
    }
}

if (! function_exists('parse_display_datetime')) {
    /**
     * Parse a mixed date value into app-timezone Carbon, or null if empty/invalid.
     */
    function parse_display_datetime(mixed $value): ?CarbonInterface
    {
        if ($value === null || $value === '' || $value === false) {
            return null;
        }

        try {
            if ($value instanceof CarbonInterface) {
                $carbon = $value->copy();
            } elseif ($value instanceof \DateTimeInterface) {
                $carbon = Carbon::instance($value);
            } else {
                $carbon = Carbon::parse((string) $value);
            }

            return $carbon->timezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
