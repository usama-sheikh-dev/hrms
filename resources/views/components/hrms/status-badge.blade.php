@props([
    'status',
    'label' => null,
    'domain' => 'attendance',
])

@php
    $display = $label ?? match ($domain) {
        'leave' => ucfirst(str_replace('_', ' ', (string) $status)),
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };

    $badgeClass = match ($domain) {
        'leave' => \App\Support\HrmsEss::leaveStatusBadgeClass((string) $status),
        default => \App\Support\HrmsEss::attendanceStatusBadgeClass((string) $status),
    };
@endphp

<span {{ $attributes->class(['badge rounded px-2 py-0.5 text-xs', $badgeClass]) }}>{{ $display }}</span>
