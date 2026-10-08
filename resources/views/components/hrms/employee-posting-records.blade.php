@props([
    'employee',
    'roleLabel' => null,
    'positionLabel' => null,
    'placementPath' => null,
    'placementSteps' => [],
    'wingLabel' => null,
    'upperHierarchyPath' => null,
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
])

@php
    use App\Models\HrmsEmployeeTransfer;
    use App\Support\HrmsEmployeeTransferPlacement;
    use App\Support\HrmsEmployeeViewData;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $emptyValue = __('N/A');
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';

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

    $placeOfPosting = trim((string) ($currentPosting?->placeOfPosting ?? ''));

    $latestTransfer = $employee->relationLoaded('transfers')
        ? $employee->transfers->sortByDesc(fn ($row) => [
            $row->effectiveDate?->timestamp ?? 0,
            (int) $row->getKey(),
        ])->first()
        : $employee->transfers()->with(HrmsEmployeeTransfer::relationNames())->reorder()->orderByDesc('effectiveDate')->orderByDesc('id')->first();

    if ($latestTransfer instanceof HrmsEmployeeTransfer) {
        $latestTransfer->loadMissing(HrmsEmployeeTransfer::relationNames());
    }

    $postedFromSummary = null;
    $postedFromTransferDate = null;

    if ($latestTransfer instanceof HrmsEmployeeTransfer) {
        $fromTransfer = HrmsEmployeeTransferPlacement::placementSummary($latestTransfer, 'from');
        if ($fromTransfer !== '—' && filled($fromTransfer)) {
            $postedFromSummary = $fromTransfer;
            $postedFromTransferDate = $latestTransfer->effectiveDate?->format('d-m-Y');
        }
    }

    if (! filled($postedFromSummary)) {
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
            ])->get();

        $priorPosting = $postingsCollection
            ->filter(fn ($row) => ! $row->isCurrent)
            ->sortByDesc(fn ($row) => [
                $row->dateTo?->timestamp ?? $row->dateFrom?->timestamp ?? 0,
                (int) $row->getKey(),
            ])
            ->first();

        if ($priorPosting) {
            $priorPosting->loadMissing([
                'orgHead',
                'orgRegionalOffice',
                'orgSubOffice',
                'orgWing',
                'orgSection',
                'orgSubSection1',
                'orgSubSection2',
                'designation',
            ]);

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
                $priorPosting->sanctionedDesignation
                    ?: $priorPosting->workingAsDesignation
                    ?: $priorPosting->designation?->name,
            ], static fn ($part) => filled($part)));

            if ($priorParts !== []) {
                $postedFromSummary = implode(' › ', $priorParts);
            }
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
        || filled($officeTypeLabel) || filled($placeOfPosting) || filled($resolvedWingLabel)
        || filled($resolvedUpperHierarchyPath) || filled($sectionUnitLabel) || filled($postedFromSummary)
        || filled($currentPosting);
@endphp

@if($hasCurrentPlacement)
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
            <x-hrms.detail-field :label="__('Posting location')" :value="filled($placeOfPosting) ? $placeOfPosting : null" :empty="$emptyValue" />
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
            @if(filled($postedFromTransferDate))
                <x-hrms.detail-field
                    :label="__('Transfer effective date')"
                    :value="$postedFromTransferDate"
                    :empty="$emptyValue"
                />
            @endif
        </dl>
    </div>
@endif

<p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Posting history') }}</p>

<x-hrms.employee-record-history-tables
    :employee="$employee"
    section="posting"
    :always-show="true"
    :show-service-records="false"
    :role-label="$roleLabel"
    :posted-from="$postedFromSummary"
    :posted-from-transfer-date="$postedFromTransferDate"
/>
