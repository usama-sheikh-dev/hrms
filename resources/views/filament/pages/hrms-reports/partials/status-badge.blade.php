@php
    $status = trim((string) ($status ?? ''));
    $normalized = strtolower($status);
    $classes = match ($normalized) {
        'absent' => 'bg-danger/10 text-danger',
        'late', 'too late' => 'bg-warning/10 text-warning',
        'on-duty', 'official duty', 'official tour' => 'bg-info/10 text-info',
        'earned leave' => 'bg-primary/10 text-primary',
        'present' => 'bg-success/10 text-success',
        default => 'bg-secondary/10 text-secondary',
    };
    $label = $status !== '' ? $status : '—';
@endphp
<span @class(['badge', $classes])>{{ $label }}</span>
