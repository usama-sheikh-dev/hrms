@php
    /** @var \App\Models\HrmsEmployee $employee */
    $employee = $employee ?? null;
    $headingName = $headingName ?? null;
    $placementSteps = $placementSteps ?? null;
    $placementPath = $placementPath ?? null;
    $wingLabel = $wingLabel ?? null;
    $upperHierarchyPath = $upperHierarchyPath ?? null;
    $recordLabel = $recordLabel ?? null;
    $fileNumber = $fileNumber ?? (filled($employee?->empNumber) ? (string) $employee->empNumber : null);
    $budgetBalance = $budgetBalance ?? null;
    $remainingPeriodOfDeputationService = $remainingPeriodOfDeputationService ?? null;

    $displayOrNull = static fn ($value) => filled($value) ? $value : null;
    $sealName = filled($headingName) ? $headingName : ($employee->full_name ?: $employee->fullName ?: 'Employee');
    $nameParts = preg_split('/\s+/', trim((string) $sealName)) ?: [];
    $seal = collect($nameParts)
        ->filter()
        ->take(2)
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->implode('');
    if ($seal === '') {
        $seal = 'EM';
    }

    $isActive = $employee->isCurrentlyActive();
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $inactiveReason = ! $isActive && filled($employee->inactiveReason)
        ? trim((string) $employee->inactiveReason)
        : null;
    $inactiveDateDisplay = ! $isActive && $employee->inactiveDate
        ? $employee->inactiveDate->format('d-m-Y')
        : null;
    $positionLabel = $employee->designation
        ? trim($employee->designation->name.(filled($employee->designation->payScaleLabel()) ? ' — '.$employee->designation->payScaleLabel() : ''))
        : ($employee->position?->name);
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $joiningDisplay = $employee->joiningDate?->format('d-m-Y');

    $resolvedPlacementSteps = (is_array($placementSteps) && $placementSteps !== [])
        ? $placementSteps
        : \App\Support\HrmsEmployeeViewData::placementSteps($employee);
    $resolvedPlacementPath = filled($placementPath)
        ? (string) $placementPath
        : \App\Support\HrmsEmployeeViewData::placementPath($employee);
    if ($resolvedPlacementPath === '' && $resolvedPlacementSteps !== []) {
        $resolvedPlacementPath = collect($resolvedPlacementSteps)->pluck('name')->filter()->implode(' › ');
    }
    $resolvedWingLabel = filled($wingLabel)
        ? (string) $wingLabel
        : \App\Support\HrmsEmployeeViewData::wingLabel($employee);
    $resolvedUpperHierarchyPath = filled($upperHierarchyPath)
        ? (string) $upperHierarchyPath
        : \App\Support\HrmsEmployeeViewData::upperHierarchyPath($employee);

    /** @var list<array{key: string, label: string, tone: string}> $statusChips */
    $statusChips = is_array($statusChips ?? null)
        ? $statusChips
        : \App\Support\HrmsEmployeeViewData::headerStatusChips($employee);

    // Split accent vs outline chips so layout can match attachment 2
    // (Active/Regular + OPS/Time Scale on top; Charge / Deputation / Death wrap below).
    $accentChips = array_values(array_filter(
        $statusChips,
        static fn (array $chip): bool => ($chip['tone'] ?? '') === 'accent'
    ));
    $otherChips = array_values(array_filter(
        $statusChips,
        static fn (array $chip): bool => ($chip['tone'] ?? '') !== 'accent'
    ));
@endphp

<div class="ir-header mt-0">
    {{-- Always left identity | right badges (attachment 2). --}}
    <div class="ir-header-top">
        <div class="ir-header-identity">
            <div class="ir-seal" aria-hidden="true">
                @if($profileUrl)
                    <img src="{{ $profileUrl }}" alt="" />
                @else
                    {{ $seal }}
                @endif
            </div>
            <div class="ir-header-identity__text">
                <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                @if(filled($fileNumber))
                    <div class="text-[13px] text-white/80 tracking-wide font-mono font-semibold">
                        {{ $fileNumber }}
                    </div>
                @endif
                @if(filled($recordLabel))
                    <div class="text-[13px] text-white/70 tracking-wide {{ filled($fileNumber) ? 'mt-0.5' : '' }}">
                        {{ $recordLabel }}
                    </div>
                @endif
                @if(filled($resolvedPlacementPath))
                    <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $resolvedPlacementPath }}</p>
                @endif
            </div>
        </div>

        <div class="ir-header-badges">
            <div class="ir-header-badges__row">
                <span @class(['ir-badge', 'is-accent' => $isActive, 'is-danger' => ! $isActive])>{{ $statusLabel }}</span>
                @if(filled($employee->employeeType?->name))
                    <span class="ir-badge">{{ $employee->employeeType->name }}</span>
                @endif
                @foreach($accentChips as $chip)
                    <span
                        @class(['ir-badge', 'ir-badge--chip', 'is-accent' => true])
                        title="{{ $chip['label'] }}"
                    >{{ $chip['label'] }}</span>
                @endforeach
            </div>
            @if($otherChips !== [])
                <div class="ir-header-badges__row">
                    @foreach($otherChips as $chip)
                        <span
                            @class([
                                'ir-badge',
                                'ir-badge--chip',
                                'is-danger' => ($chip['tone'] ?? '') === 'danger',
                            ])
                            title="{{ $chip['label'] }}"
                        >{{ $chip['label'] }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="ir-meta-row">
        <div class="ir-meta">
            <div class="label">{{ __('Designation') }}</div>
            <div class="value">{{ $displayOrNull($positionLabel) ?? '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Wing / Department') }}</div>
            <div class="value">{{ $displayOrNull($resolvedWingLabel) ?? '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Upper Hierarchy') }}</div>
            <div class="value">{{ $displayOrNull($resolvedUpperHierarchyPath) ?? '—' }}</div>
        </div>
        <div class="ir-meta">
            <div class="label">{{ __('Date of Joining') }}</div>
            <div class="value">{{ $displayOrNull($joiningDisplay) ?? '—' }}</div>
        </div>
        @if(filled($inactiveReason))
            <div class="ir-meta">
                <div class="label">{{ __('Inactive Reason') }}</div>
                <div class="value">{{ $inactiveReason }}</div>
            </div>
        @endif
        @if(filled($inactiveDateDisplay))
            <div class="ir-meta">
                <div class="label">{{ __('Inactive Date') }}</div>
                <div class="value">{{ $inactiveDateDisplay }}</div>
            </div>
        @endif
        @if(filled($budgetBalance))
            <div class="ir-meta">
                <div class="label">{{ __('Balance') }}</div>
                <div class="value tabular-nums">{{ $budgetBalance }}</div>
            </div>
        @endif
        @if(filled($remainingPeriodOfDeputationService))
            <div class="ir-meta">
                <div class="label">{{ __('Remaining period of deputation / Service') }}</div>
                <div class="value">{{ $remainingPeriodOfDeputationService }}</div>
            </div>
        @endif
    </div>
</div>
