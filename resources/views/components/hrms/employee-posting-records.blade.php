@props([
    'employee',
    'roleLabel' => null,
    'positionLabel' => null,
    'placementPath' => null,
    'placementSteps' => [],
    'wingLabel' => null,
    'upperHierarchyPath' => null,
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'stackClass' => 'space-y-2',
    /** When false, skip the current-placement summary card (e.g. Edit history list). */
    'showPlacementSummary' => true,
])

@php
    use App\Support\HrmsEmployeeViewData;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $emptyValue = __('N/A');
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
    $formatDate = fn ($date) => $date?->format('d-m-Y') ?? null;

    $steps = is_array($placementSteps) && $placementSteps !== []
        ? $placementSteps
        : HrmsEmployeeViewData::placementSteps($employee);

    $path = filled($placementPath)
        ? (string) $placementPath
        : HrmsEmployeeViewData::placementPath($employee);
    if ($path === '' && $steps !== []) {
        $path = collect($steps)->pluck('name')->filter()->implode(' › ');
    }

    $resolvedWingLabel = filled($wingLabel)
        ? (string) $wingLabel
        : HrmsEmployeeViewData::wingLabel($employee);

    $resolvedUpperHierarchyPath = filled($upperHierarchyPath)
        ? (string) $upperHierarchyPath
        : HrmsEmployeeViewData::upperHierarchyPath($employee);

    $sectionUnitLabel = null;
    $sectionStep = collect($steps)->firstWhere('level', HrmsOrganogram::LEVEL_SECTION);
    if (filled($sectionStep['name'] ?? null)) {
        $sectionUnitLabel = (string) $sectionStep['name'];
    } else {
        foreach (array_reverse($steps) as $step) {
            $level = $step['level'] ?? null;
            if (in_array($level, [
                HrmsOrganogram::LEVEL_HEAD,
                HrmsOrganogram::LEVEL_WING,
            ], true)) {
                continue;
            }
            if (filled($step['name'] ?? null)) {
                $sectionUnitLabel = (string) $step['name'];
                break;
            }
        }
    }

    $currentPosting = $employee->relationLoaded('currentPosting')
        ? $employee->currentPosting
        : null;
    if (! $currentPosting) {
        $employee->loadMissing('currentPosting');
        $currentPosting = $employee->currentPosting;
    }
    if (! $currentPosting && $employee->relationLoaded('postings')) {
        $currentPosting = $employee->postings->firstWhere('isCurrent', true);
    }

    $officeTypeLabel = filled($currentPosting?->officeScope)
        ? HrmsOfficeScope::label($currentPosting->officeScope)
        : null;

    $postedFromSummary = null;

    $postingsCollection = $employee->relationLoaded('postings')
        ? $employee->postings
        : $employee->postings()->with([
            'orgHead',
            'orgRegionalOffice',
            'orgSubOffice',
            'orgWing',
            'orgSection',
            'orgSubSection1',
            'orgSubSection2',
            'designation',
            'opsDesignation.payScale',
        ])->get();

    $postingsCollection->loadMissing([
        'orgHead',
        'orgRegionalOffice',
        'orgSubOffice',
        'orgWing',
        'orgSection',
        'orgSubSection1',
        'orgSubSection2',
        'designation',
        'opsDesignation.payScale',
    ]);

    $priorPosting = $postingsCollection
        ->filter(fn ($row) => ! $row->isCurrent)
        ->sortByDesc(fn ($row) => [
            $row->dateTo?->timestamp ?? $row->dateFrom?->timestamp ?? 0,
            (int) $row->getKey(),
        ])
        ->first();

    if ($priorPosting) {
        $priorParts = array_values(array_filter([
            $priorPosting->orgHead?->name,
            filled($priorPosting->orgRegionalOffice?->name)
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $priorPosting->orgRegionalOffice->name, 'RO')
                : null,
            filled($priorPosting->orgSubOffice?->name)
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $priorPosting->orgSubOffice->name, 'SO')
                : null,
            $priorPosting->orgWing?->name,
            $priorPosting->orgSection?->name,
            $priorPosting->orgSubSection1?->name,
            $priorPosting->orgSubSection2?->name,
            $priorPosting->designation?->name,
        ], static fn ($part) => filled($part)));

        if ($priorParts !== []) {
            $postedFromSummary = implode(' › ', $priorParts);
        }
    }

    $coveredLevels = [
        HrmsOrganogram::LEVEL_WING => filled($resolvedWingLabel),
        HrmsOrganogram::LEVEL_SECTION => filled($sectionUnitLabel),
    ];

    $extraSteps = collect($steps)->filter(function (array $step) use ($coveredLevels, $resolvedWingLabel, $sectionUnitLabel): bool {
        $level = $step['level'] ?? null;
        $name = trim((string) ($step['name'] ?? ''));
        if ($name === '') {
            return false;
        }
        if ($level === HrmsOrganogram::LEVEL_WING && ($coveredLevels[HrmsOrganogram::LEVEL_WING] ?? false)) {
            return false;
        }
        if ($level === HrmsOrganogram::LEVEL_SECTION && ($coveredLevels[HrmsOrganogram::LEVEL_SECTION] ?? false)
            && $name === trim((string) $sectionUnitLabel)) {
            return false;
        }
        if ($level === HrmsOrganogram::LEVEL_WING && $name === trim((string) $resolvedWingLabel)) {
            return false;
        }

        return true;
    })->values()->all();

    $hasCurrentPlacement = $steps !== [] || filled($path) || filled($positionLabel) || filled($roleLabel)
        || filled($officeTypeLabel) || filled($resolvedWingLabel)
        || filled($resolvedUpperHierarchyPath) || filled($sectionUnitLabel) || filled($postedFromSummary)
        || filled($currentPosting);

    $sortedPostings = $postingsCollection
        ->sortByDesc(fn ($row) => [(int) $row->isCurrent, $row->dateFrom?->timestamp ?? 0, (int) $row->getKey()])
        ->values();
@endphp

@if($showPlacementSummary && $hasCurrentPlacement)
    <div class="{{ $cardClass }} mb-4">
        <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Current organizational placement') }}</p>
        @if(filled($path))
            <p class="text-sm font-medium text-slate-900 mb-3 break-words">{{ $path }}</p>
        @endif
        <dl class="{{ $fieldGrid }}">
            @if(filled($roleLabel) && $roleLabel !== $emptyValue)
                <x-hrms.detail-field :label="__('Designation in NAVTTC')" :value="$roleLabel" />
            @endif
            <x-hrms.detail-field :label="__('Current position')" :value="$positionLabel" :empty="$emptyValue" />
            <x-hrms.detail-field :label="__('Place of Posting')" :value="$officeTypeLabel" :empty="$emptyValue" />
            <x-hrms.detail-field :label="__('Wing / Department')" :value="$resolvedWingLabel" :empty="$emptyValue" />
            <x-hrms.detail-field :label="__('Section / Unit')" :value="$sectionUnitLabel" :empty="$emptyValue" />
            <x-hrms.detail-field
                :label="__('Upper Hierarchy')"
                :value="$resolvedUpperHierarchyPath"
                colSpan="full"
                :empty="$emptyValue"
            />
            <x-hrms.detail-field
                :label="__('Organizational placement')"
                :value="filled($path) ? $path : null"
                colSpan="full"
                :empty="$emptyValue"
            />
            @foreach($extraSteps as $step)
                <x-hrms.detail-field
                    :label="$step['label'] ?? __('Unit')"
                    :value="$step['name'] ?? null"
                    :empty="$emptyValue"
                />
            @endforeach
            <x-hrms.detail-field
                :label="__('Previous posting / Posted from')"
                :value="$postedFromSummary"
                colSpan="full"
                :empty="$emptyValue"
            />
        </dl>
    </div>
@endif

@if($sortedPostings->isNotEmpty())
    {{-- Nested ad-accordion panels; children stay closed until the user expands one (same as Training/Documents). --}}
    <div
        class="{{ $stackClass }} hrms-postings-view-accordion"
        x-data="{
            openKey: '',
            toggle(key) {
                this.openKey = this.openKey === key ? '' : key;
            },
            isOpen(key) {
                return this.openKey === key;
            },
        }"
    >
        <div class="ad-accordion space-y-2">
            @foreach($sortedPostings as $row)
                @php
                    $key = (string) $row->getKey();
                    $index = $loop->iteration;
                    $designationName = trim((string) ($row->designation?->name ?? ''));
                    $placeLabel = filled($row->officeScope) ? HrmsOfficeScope::label($row->officeScope) : null;
                    $headerTitle = $designationName !== ''
                        ? __('Posting :n — :title', ['n' => $index, 'title' => $designationName])
                        : __('Posting :n', ['n' => $index]);
                    $from = $formatDate($row->dateFrom);
                    $to = $row->dateTo
                        ? $formatDate($row->dateTo)
                        : ($row->isCurrent ? __('Present') : null);
                    $statusLabel = $row->isCurrent ? __('Current') : __('Previous');
                @endphp
                <div
                    wire:key="view-posting-{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                <span @class([
                                    'me-1',
                                    'text-success' => $row->isCurrent,
                                    'text-slate-500' => ! $row->isCurrent,
                                ])>{{ $statusLabel }}</span>
                                @if(filled($placeLabel))
                                    · {{ $placeLabel }}
                                @else
                                    · {{ __('Expand to view') }}
                                @endif
                                @if(filled($from) || filled($to))
                                    · {{ $from ?: '—' }} → {{ $to ?: '—' }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4">
                            <x-hrms.employee-posting-record-detail
                                :row="$row"
                                :employee="$employee"
                                :role-label="$roleLabel"
                                :posted-from="$postedFromSummary"
                                :field-grid="$fieldGrid"
                            />
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No posting records recorded yet.') }}</p>
@endif
