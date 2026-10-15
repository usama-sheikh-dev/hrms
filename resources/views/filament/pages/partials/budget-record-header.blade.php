@php
    /** @var \App\Models\HrmsBudget|null $budget */
    $budget = $budget ?? null;
    $sectionLabel = $sectionLabel ?? __('Budget');
    $allocation = is_array($allocation ?? null) ? $allocation : [];
    $recordLabel = $recordLabel ?? __('Budget allocation');
    $headerBadge = $headerBadge ?? __('Re-appropriate');

    $isActive = (bool) ($budget?->isActive);
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $periodLabel = $budget
        ? \App\Support\HrmsBudgetService::periodLabel($budget)
        : '—';
    $categoryLabel = $sectionLabel;
    $seal = $budget && (string) $budget->category === \App\Models\HrmsBudget::CATEGORY_HOUSE
        ? 'HB'
        : 'MB';
    $title = $categoryLabel;
@endphp

<div class="ir-header mt-0">
    <div class="flex items-start justify-between gap-6 flex-wrap">
        <div class="flex gap-5 items-center min-w-0">
            <div class="ir-seal" aria-hidden="true">{{ $seal }}</div>
            <div class="min-w-0">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $title }}</p>
                <div class="text-[13px] text-white/70 tracking-wide">
                    {{ $recordLabel }}
                    @if(filled($periodLabel) && $periodLabel !== '—')
                        &nbsp;·&nbsp; <b class="text-white/90 font-semibold">{{ $periodLabel }}</b>
                    @endif
                </div>
            </div>
        </div>
        <div class="flex gap-2 flex-wrap">
            <span @class(['ir-badge', 'is-accent' => $isActive])>{{ $statusLabel }}</span>
            <span class="ir-badge">{{ $headerBadge }}</span>
        </div>
    </div>

    <div class="ir-meta-row">
        <div class="ir-meta">
            <div class="label">{{ __('Allocated') }}</div>
            <div class="value tabular-nums">{{ $allocation['allocated'] ?? '0.00' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Re-appropriation') }}</div>
            <div class="value tabular-nums">{{ $allocation['reappropriation'] ?? '0.00' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Expenditure') }}</div>
            <div class="value tabular-nums">{{ $allocation['expenditure'] ?? '0.00' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Balance') }}</div>
            <div class="value tabular-nums">{{ $allocation['balance'] ?? '0.00' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Start Date') }}</div>
            <div class="value">{{ $budget?->startDate?->format('d-m-Y') ?? '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('End Date') }}</div>
            <div class="value">{{ $budget?->endDate?->format('d-m-Y') ?? '—' }}</div>
        </div>
    </div>
</div>
