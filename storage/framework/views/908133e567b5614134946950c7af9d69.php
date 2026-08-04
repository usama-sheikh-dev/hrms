<?php
    $status = trim((string) ($status ?? ''));
    $normalized = strtolower($status);
    $classes = match ($normalized) {
        'absent' => 'bg-danger/10 text-danger',
        'late' => 'bg-warning/10 text-warning',
        'present' => 'bg-success/10 text-success',
        default => 'bg-secondary/10 text-secondary',
    };
    $label = $status !== '' ? $status : '—';
?>
<span class="<?php echo \Illuminate\Support\Arr::toCssClasses(['badge', $classes]); ?>"><?php echo e($label); ?></span>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/filament/pages/hrms-reports/partials/status-badge.blade.php ENDPATH**/ ?>