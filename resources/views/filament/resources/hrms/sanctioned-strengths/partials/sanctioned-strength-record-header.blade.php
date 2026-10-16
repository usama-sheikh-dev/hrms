@php
    /** @var \App\Models\HrmsSanctionedStrength $strength */
    $strength = $strength ?? null;
    $typeLabel = $typeLabel ?? null;
    $allocatedTotal = (int) ($allocatedTotal ?? 0);
    $requiresProject = (bool) ($requiresProject ?? false);
    $recordLabel = $recordLabel ?? __('Sanctioned Strength record');

    $sanctionedTotal = (int) ($strength?->sanctioned ?? 0);
    $remainingSeats = max(0, $sanctionedTotal - $allocatedTotal);
    $overAllocated = $allocatedTotal > $sanctionedTotal;

    $designationName = trim((string) ($strength?->designation?->name ?? ''));
    $sealName = $designationName !== '' ? $designationName : __('Sanctioned Strength');
    $nameParts = preg_split('/\s+/', trim($sealName)) ?: [];
    $seal = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($seal === '') {
        $seal = 'SS';
    }

    $isActive = $strength?->status === 'active';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $payScaleLabel = $strength?->designation?->payScaleLabel();
    $employmentTypeLabel = filled($typeLabel)
        ? (string) $typeLabel
        : (string) ($strength?->employeeType?->name ?? '');
    $projectName = $strength?->project?->name;
@endphp

<div class="ir-header mt-0">
    <div class="flex items-start justify-between gap-6 flex-wrap">
        <div class="flex gap-5 items-center min-w-0">
            <div class="ir-seal" aria-hidden="true">{{ $seal }}</div>
            <div class="min-w-0">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                <div class="text-[13px] text-white/70 tracking-wide">
                    {{ $recordLabel }}
                    @if(filled($employmentTypeLabel))
                        &nbsp;·&nbsp; <b class="text-white/90 font-semibold">{{ $employmentTypeLabel }}</b>
                    @endif
                </div>
                @if($requiresProject && filled($projectName))
                    <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $projectName }}</p>
                @endif
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span @class(['ir-badge', 'is-accent' => $isActive])>{{ $statusLabel }}</span>
            @if(filled($employmentTypeLabel))
                <span class="ir-badge">{{ $employmentTypeLabel }}</span>
            @endif
        </div>
    </div>

    <div class="ir-meta-row">
        <div class="ir-meta">
            <div class="label">{{ __('Designation') }}</div>
            <div class="value">{{ $designationName !== '' ? $designationName : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Pay scale') }}</div>
            <div class="value">{{ filled($payScaleLabel) ? $payScaleLabel : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Sanctioned') }}</div>
            <div class="value tabular-nums">{{ number_format($sanctionedTotal) }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Allocated') }}</div>
            <div @class([
                'value tabular-nums',
                'text-danger' => $overAllocated,
            ])>{{ number_format($allocatedTotal) }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ $overAllocated ? __('Over by') : __('Remaining') }}</div>
            <div @class([
                'value tabular-nums',
                'text-danger' => $overAllocated,
            ])>
                {{ number_format($overAllocated ? ($allocatedTotal - $sanctionedTotal) : $remainingSeats) }}
            </div>
        </div>
        @if($requiresProject)
            <div class="ir-meta">
                <div class="label">{{ __('Project') }}</div>
                <div class="value">{{ filled($projectName) ? $projectName : '—' }}</div>
            </div>
        @endif
        <div class="ir-meta">
            <div class="label">{{ __('Employment type') }}</div>
            <div class="value">{{ filled($employmentTypeLabel) ? $employmentTypeLabel : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Status') }}</div>
            <div class="value">{{ $statusLabel }}</div>
        </div>
    </div>
</div>
