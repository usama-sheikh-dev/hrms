@php
    $status = strtolower((string) ($status ?? ''));
    // HRMS attendance does not use a separate "late" status — treat as present.
    if ($status === 'late') {
        $status = 'present';
    }
    $classes = match ($status) {
        'present' => 'bg-success/10 text-success',
        'absent' => 'bg-danger/10 text-danger',
        'half_day' => 'bg-info/10 text-info',
        'on_leave' => 'bg-primary/10 text-primary',
        default => 'bg-secondary/10 text-secondary',
    };
    $label = str_replace('_', ' ', $status ?: '—');
@endphp
<span @class(['badge capitalize', $classes])>{{ __($label) }}</span>
