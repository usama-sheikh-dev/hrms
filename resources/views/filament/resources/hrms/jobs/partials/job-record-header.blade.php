@php
    /** @var \App\Models\HrmsJob $job */
    $job = $job ?? null;
    $statusLabel = $statusLabel ?? \App\Support\HrmsJobPosting::statusLabel((string) ($job?->status ?? ''));
    $recordLabel = $recordLabel ?? __('Job Posting');

    $title = trim((string) ($job?->title ?? ''));
    $sealName = $title !== '' ? $title : __('Job Posting');
    $nameParts = preg_split('/\s+/', trim($sealName)) ?: [];
    $seal = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($seal === '') {
        $seal = 'JP';
    }

    $status = (string) ($job?->status ?? '');
    $isOpen = $status === 'open';
    $jobCode = $job?->jobCode;
    $employmentType = trim((string) ($job?->employmentType ?? ''));
    $location = trim((string) ($job?->location ?? ''));
    $bps = trim((string) ($job?->bps ?? ''));
    $positionsCount = $job?->positionsCount;
    $closesAt = $job?->closesAt?->format('d M Y');
@endphp

<div class="ir-header mt-0">
    <div class="flex items-start justify-between gap-6 flex-wrap">
        <div class="flex gap-5 items-center min-w-0">
            <div class="ir-seal" aria-hidden="true">{{ $seal }}</div>
            <div class="min-w-0">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                <div class="text-[13px] text-white/70 tracking-wide">
                    {{ $recordLabel }}
                    @if(filled($jobCode))
                        &nbsp;·&nbsp; <b class="text-white/90 font-semibold font-mono">{{ $jobCode }}</b>
                    @endif
                </div>
                @if($employmentType !== '')
                    <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $employmentType }}</p>
                @endif
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span @class([
                'ir-badge',
                'is-accent' => $isOpen,
            ])>{{ $statusLabel }}</span>
            @if($employmentType !== '')
                <span class="ir-badge">{{ $employmentType }}</span>
            @endif
        </div>
    </div>

    <div class="ir-meta-row">
        <div class="ir-meta">
            <div class="label">{{ __('Reference code') }}</div>
            <div class="value font-mono text-[13px]">{{ filled($jobCode) ? $jobCode : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('BPS scale') }}</div>
            <div class="value">{{ $bps !== '' ? $bps : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Vacancies') }}</div>
            <div class="value tabular-nums">{{ $positionsCount !== null ? (string) $positionsCount : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Closing date') }}</div>
            <div class="value">{{ filled($closesAt) ? $closesAt : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Location') }}</div>
            <div class="value">{{ $location !== '' ? $location : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Appointment mode') }}</div>
            <div class="value">{{ $employmentType !== '' ? $employmentType : '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Status') }}</div>
            <div class="value">{{ $statusLabel }}</div>
        </div>
    </div>
</div>
