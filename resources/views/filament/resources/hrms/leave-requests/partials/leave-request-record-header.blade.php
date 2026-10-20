@php
    /** @var \App\Models\HrmsLeaveRequest $leave */
    $leave = $leave ?? null;
    $leaveTypeSummary = $leaveTypeSummary ?? '';
    $recordLabel = $recordLabel ?? __('Leave Record');

    $employeeName = trim((string) ($leave?->employee?->full_name ?? ''));
    $sealName = $employeeName !== '' ? $employeeName : __('Leave Request');
    $nameParts = preg_split('/\s+/', trim($sealName)) ?: [];
    $seal = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($seal === '') {
        $seal = 'LR';
    }

    $status = (string) ($leave?->status ?? '');
    $statusLabel = $status !== '' ? ucfirst($status) : __('Unknown');
    $isPending = $status === 'pending';
    $isApproved = $status === 'approved';
    $employeeCode = $leave?->employee?->employeeCode;
    $dateRange = $leave?->displayDateRange() ?? '—';
    $totalDays = filled($leave?->totalDays) ? (string) $leave->totalDays : '—';
    $typeLabel = filled($leaveTypeSummary)
        ? (string) $leaveTypeSummary
        : (\App\Support\HrmsLeaveNature::typeNameForLeaveRequest($leave) ?: '—');
@endphp

<div class="ir-header mt-0">
    <div class="flex items-start justify-between gap-6 flex-wrap">
        <div class="flex gap-5 items-center min-w-0">
            <div class="ir-seal" aria-hidden="true">{{ $seal }}</div>
            <div class="min-w-0">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                <div class="text-[13px] text-white/70 tracking-wide">
                    {{ $recordLabel }}
                    @if(filled($employeeCode))
                        &nbsp;·&nbsp; <b class="text-white/90 font-semibold font-mono">{{ $employeeCode }}</b>
                    @endif
                </div>
                @if(filled($typeLabel) && $typeLabel !== '—')
                    <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $typeLabel }}</p>
                @endif
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span @class([
                'ir-badge',
                'is-accent' => $isApproved || $isPending,
            ])>{{ $statusLabel }}</span>
            @if(filled($typeLabel) && $typeLabel !== '—')
                <span class="ir-badge">{{ $typeLabel }}</span>
            @endif
        </div>
    </div>

    <div class="ir-meta-row">
        <div class="ir-meta">
            <div class="label">{{ __('Leave Type') }}</div>
            <div class="value">{{ $typeLabel }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Leave Dates') }}</div>
            <div class="value">{{ $dateRange }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Period of Leave (Days)') }}</div>
            <div class="value tabular-nums">{{ $totalDays }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Employee Code') }}</div>
            <div class="value font-mono text-[13px]">{{ filled($employeeCode) ? $employeeCode : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Status') }}</div>
            <div class="value">{{ $statusLabel }}</div>
        </div>
    </div>
</div>
