@php
    $status = trim((string) ($status ?? ''));
    $normalized = strtolower($status);
    $classes = match ($normalized) {
        'absent' => 'bg-danger/10 text-danger',
        'late' => 'bg-warning/10 text-warning',
        'present' => 'bg-success/10 text-success',
        'on-duty', 'on duty' => 'bg-primary/10 text-primary',
        'too late' => 'bg-orange-500/10 text-orange-600',
        'official duty' => 'bg-indigo-500/10 text-indigo-600',
        'earned leave' => 'bg-teal-500/10 text-teal-600',
        'official tour' => 'bg-purple-500/10 text-purple-600',
        default => 'bg-secondary/10 text-secondary',
    };
    $label = $status !== '' ? $status : '—';
@endphp
<span @class(['badge', $classes])>{{ $label }}</span>
