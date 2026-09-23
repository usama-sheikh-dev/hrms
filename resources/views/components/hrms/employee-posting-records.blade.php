@props([
    'employee',
    'roleLabel' => null,
    'positionLabel' => null,
    'placementPath' => null,
    'placementSteps' => [],
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
])

@php
    use App\Models\HrmsEmployeeTransfer;
    use App\Support\HrmsEmployeeTransferPlacement;
    use App\Support\HrmsEmployeeViewData;
    use App\Support\HrmsOfficeScope;

    $emptyValue = __('N/A');
    $cardClass = 'rounded-lg border border-slate-200 bg-white p-4 shadow-sm';

    $steps = is_array($placementSteps) ? $placementSteps : [];
    if ($steps === []) {
        $steps = HrmsEmployeeViewData::placementSteps($employee);
    }

    $path = filled($placementPath)
        ? (string) $placementPath
        : collect($steps)->pluck('name')->filter()->implode(' › ');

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

    $postedFromSummary = $latestTransfer instanceof HrmsEmployeeTransfer
        ? HrmsEmployeeTransferPlacement::placementSummary($latestTransfer, 'from')
        : null;
    if ($postedFromSummary === '—') {
        $postedFromSummary = null;
    }

    $hasCurrentPlacement = $steps !== [] || filled($path) || filled($positionLabel) || filled($roleLabel)
        || filled($officeTypeLabel) || filled($placeOfPosting) || filled($postedFromSummary);
@endphp

@if($hasCurrentPlacement)
    <div class="{{ $cardClass }} mb-4">
        <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Current organizational placement') }}</p>
        @if(filled($path))
            <p class="text-sm font-medium text-slate-900 mb-3 break-words">{{ $path }}</p>
        @endif
        <dl class="{{ $fieldGrid }}">
            @if(filled($roleLabel) && $roleLabel !== $emptyValue)
                <x-hrms.detail-field :label="__('NAVTTC Role / Designation in NAVTTC')" :value="$roleLabel" />
            @endif
            @if(filled($positionLabel))
                <x-hrms.detail-field :label="__('Current position')" :value="$positionLabel" />
            @endif
            @if(filled($officeTypeLabel))
                <x-hrms.detail-field :label="__('Office Type / Place of Posting')" :value="$officeTypeLabel" />
            @endif
            @if(filled($placeOfPosting))
                <x-hrms.detail-field :label="__('Posting location')" :value="$placeOfPosting" />
            @endif
            @foreach($steps as $step)
                <x-hrms.detail-field
                    :label="$step['label'] ?? __('Unit')"
                    :value="$step['name'] ?? null"
                />
            @endforeach
            @if(filled($postedFromSummary))
                <x-hrms.detail-field
                    :label="__('Previous posting / Posted from')"
                    :value="$postedFromSummary"
                    colSpan="full"
                />
                @if(filled($latestTransfer?->effectiveDate))
                    <x-hrms.detail-field
                        :label="__('Transfer effective date')"
                        :value="$latestTransfer->effectiveDate->format('d-m-Y')"
                    />
                @endif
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
/>
