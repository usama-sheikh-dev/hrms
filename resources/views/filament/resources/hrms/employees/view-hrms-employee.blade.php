@php
    /** @var \App\Models\HrmsEmployee $employee */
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

    $isActive = $employee->isActive && $employee->status === 'active';
    $statusLabel = $isActive ? __('Active') : __('Inactive');
    $positionLabel = $employee->designation
        ? trim($employee->designation->name.(filled($employee->designation->payScaleLabel()) ? ' — '.$employee->designation->payScaleLabel() : ''))
        : ($employee->position?->name);
    $profileUrl = filled($employee->profilePhoto)
        ? asset('storage/'.$employee->profilePhoto)
        : null;
    $joiningDisplay = $employee->joiningDate?->format('d-m-Y');

    $resolvedPlacementSteps = (is_array($placementSteps ?? null) && $placementSteps !== [])
        ? $placementSteps
        : \App\Support\HrmsEmployeeViewData::placementSteps($employee);
    $resolvedPlacementPath = filled($placementPath ?? null)
        ? (string) $placementPath
        : \App\Support\HrmsEmployeeViewData::placementPath($employee);
    if ($resolvedPlacementPath === '' && $resolvedPlacementSteps !== []) {
        $resolvedPlacementPath = collect($resolvedPlacementSteps)->pluck('name')->filter()->implode(' › ');
    }
    $resolvedWingLabel = filled($wingLabel ?? null)
        ? (string) $wingLabel
        : \App\Support\HrmsEmployeeViewData::wingLabel($employee);
    $resolvedUpperHierarchyPath = filled($upperHierarchyPath ?? null)
        ? (string) $upperHierarchyPath
        : \App\Support\HrmsEmployeeViewData::upperHierarchyPath($employee);
    $resolvedUpperHierarchySteps = (is_array($upperHierarchySteps ?? null) && $upperHierarchySteps !== [])
        ? $upperHierarchySteps
        : \App\Support\HrmsEmployeeViewData::upperHierarchySteps($employee);
@endphp

{{-- Single Livewire root: styles must stay inside this div so $wire can resolve. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses()))>
    @include('partials.record-detail-styles')
    @include('partials.ad-accordion-styles')

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="ir-header mt-0">
                <div class="flex items-start justify-between gap-6 flex-wrap">
                    <div class="flex gap-5 items-center min-w-0">
                        <div class="ir-seal" aria-hidden="true">
                            @if($profileUrl)
                                <img src="{{ $profileUrl }}" alt="" />
                            @else
                                {{ $seal }}
                            @endif
                        </div>
                        <div class="min-w-0">
                            <p class="text-[20px] leading-tight font-semibold mb-1 text-white break-words">{{ $sealName }}</p>
                            <div class="text-[13px] text-white/70 tracking-wide">
                                {{ __('Employee record') }}
                                @if(filled($employee->employeeCode))
                                    &nbsp;·&nbsp; <b class="text-white/90 font-semibold font-mono">{{ $employee->employeeCode }}</b>
                                @endif
                            </div>
                            @if(filled($resolvedPlacementPath))
                                <p class="text-[12px] text-white/75 mt-1.5 mb-0 break-words">{{ $resolvedPlacementPath }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="flex gap-2 flex-wrap">
                        <span @class(['ir-badge', 'is-accent' => $isActive])>{{ $statusLabel }}</span>
                        @if(filled($employee->employeeType?->name))
                            <span class="ir-badge">{{ $employee->employeeType->name }}</span>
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
                        <div class="label">{{ __('Employee Code') }}</div>
                        <div class="value font-mono text-[13px]">{{ $displayOrNull($employee->employeeCode) ?? '—' }}</div>
                    </div>
                    <div class="ir-meta">
                        <div class="label">{{ __('Date of Joining') }}</div>
                        <div class="value">{{ $displayOrNull($joiningDisplay) ?? '—' }}</div>
                    </div>
                    <div class="ir-meta">
                        <div class="label">{{ __('Status') }}</div>
                        <div @class(['value', 'is-active' => $isActive])>
                            ● {{ $statusLabel }}
                        </div>
                    </div>
                </div>
            </div>

            <x-hrms.employee-details-sections
                layout="record"
                :show-hero="false"
                :employee="$employee"
                :heading-name="$headingName"
                :role-label="$roleLabel"
                :placement-steps="$resolvedPlacementSteps"
                :placement-path="$resolvedPlacementPath"
                :wing-label="$resolvedWingLabel"
                :upper-hierarchy-path="$resolvedUpperHierarchyPath"
                :upper-hierarchy-steps="$resolvedUpperHierarchySteps"
            />
        </div>
    </div>

    <x-media-preview-modal />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
