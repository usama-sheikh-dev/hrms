@props([
    'row',
    'employee' => null,
    'roleLabel' => null,
    'postedFrom' => null,
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
])

@php
    use App\Support\HrmsEmployeeViewData;
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $emptyValue = __('N/A');
    $formatDate = fn ($date) => $date?->format('d-m-Y');
    $placeLabel = filled($row->officeScope) ? HrmsOfficeScope::label($row->officeScope) : null;
    $from = $formatDate($row->dateFrom);
    $to = $row->dateTo
        ? $formatDate($row->dateTo)
        : ($row->isCurrent ? __('Present') : null);

    $placementLabels = HrmsEmployeeViewData::placementFieldLabels();
    $postingPlacement = [
        ['label' => $placementLabels[HrmsOrganogram::LEVEL_HEAD] ?? __('Head'), 'value' => $row->orgHead?->name],
        [
            'label' => $placementLabels[HrmsOrganogram::LEVEL_REGIONAL_OFFICE] ?? __('Regional Office'),
            'value' => filled($row->orgRegionalOffice?->name)
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $row->orgRegionalOffice->name, 'RO')
                : null,
        ],
        [
            'label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_OFFICE] ?? __('Sub Office'),
            'value' => filled($row->orgSubOffice?->name)
                ? HrmsOfficeScope::formatOfficeBranchLabel((string) $row->orgSubOffice->name, 'SO')
                : null,
        ],
        ['label' => $placementLabels[HrmsOrganogram::LEVEL_WING] ?? __('Wing'), 'value' => $row->orgWing?->name],
        ['label' => $placementLabels[HrmsOrganogram::LEVEL_SECTION] ?? __('Director'), 'value' => $row->orgSection?->name],
        ['label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? __('Deputy Director'), 'value' => $row->orgSubSection1?->name],
        ['label' => $placementLabels[HrmsOrganogram::LEVEL_SUB_SECTION_2] ?? __('Assistant Director'), 'value' => $row->orgSubSection2?->name],
    ];

    $projectName = null;
    if ($row->isCurrent && $employee) {
        $employee->loadMissing(['contractPsdp.project', 'shortTermDetail.project']);
        $projectName = $employee->resolvedProject()?->name;
    }
@endphp

<dl class="{{ $fieldGrid }}">
    @if(filled($roleLabel) && $row->isCurrent)
        <x-hrms.detail-field :label="__('Designation in NAVTTC')" :value="$roleLabel" />
    @endif
    @if(filled($projectName))
        <x-hrms.detail-field :label="__('Project Name')" :value="$projectName" />
    @endif
    <x-hrms.detail-field :label="__('Designation / post')" :value="$row->designation?->name" />
    <x-hrms.detail-field :label="__('Place of Posting')" :value="$placeLabel" />
    @foreach($postingPlacement as $placementField)
        @if(filled($placementField['value'] ?? null))
            <x-hrms.detail-field
                :label="$placementField['label']"
                :value="$placementField['value']"
                :empty="$emptyValue"
            />
        @endif
    @endforeach
    @if($row->isCurrent && filled($postedFrom))
        <x-hrms.detail-field
            :label="__('Previous posting / Posted from')"
            :value="$postedFrom"
            colSpan="full"
            :empty="$emptyValue"
        />
    @endif
    <x-hrms.detail-field :label="__('Period From')" :value="$from" :empty="$emptyValue" />
    <x-hrms.detail-field :label="__('Period To')" :value="$to" :empty="$emptyValue" />
    <x-hrms.detail-field :label="__('Duration')" :value="$row->duration" :empty="$emptyValue" />
    @if($row->opsEnabled)
        <x-hrms.detail-field :label="__('Own Pay Scale')" :value="__('Yes')" />
        <x-hrms.detail-field
            :label="__('OPS Pay Scale')"
            :value="$row->opsDesignation?->payScaleLabel()"
            :empty="$emptyValue"
        />
        <x-hrms.detail-field
            :label="__('OPS Designation')"
            :value="$row->opsDesignation?->name"
            :empty="$emptyValue"
        />
    @endif
    @if(filled($row->remarks))
        <x-hrms.detail-field :label="__('Description')" :value="$row->remarks" colSpan="full" />
    @endif
</dl>
