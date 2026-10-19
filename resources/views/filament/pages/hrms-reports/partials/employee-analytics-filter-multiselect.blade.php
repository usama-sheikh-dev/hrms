@php
    $officeType = (string) ($officeType ?? ($this->officeType ?? ''));
    $optionsKey = md5(json_encode($dropdown['options'] ?? []));
    $cascadeKey = match ($dropdown['wireModel']) {
        'orgWingFilters' => $officeType.'|'.md5(json_encode([
            $this->orgRegionalOfficeFilters ?? [],
            $this->orgSubOfficeFilters ?? [],
        ])),
        'orgSectionFilters' => md5(json_encode($this->orgWingFilters ?? [])),
        'orgSubSection1Filters' => md5(json_encode($this->orgSectionFilters ?? [])),
        'orgSubSection2Filters' => md5(json_encode($this->orgSubSection1Filters ?? [])),
        'designationFilters' => md5(json_encode($this->appointmentModeFilters ?? [])),
        'bpsBandFilters' => md5(json_encode($this->designationFilters ?? [])),
        default => $officeType,
    };
@endphp
<div wire:key="ea-filter-{{ $dropdown['wireModel'] }}-{{ $cascadeKey }}-{{ $optionsKey }}">
    <x-hrms.list-filter-multiselect
        :options="$dropdown['options']"
        :wireModel="$dropdown['wireModel']"
        :placeholder="$dropdown['placeholder']"
        :searchPlaceholder="$dropdown['searchPlaceholder']"
        :label="$dropdown['label']"
        :summarySingular="$dropdown['summarySingular'] ?? ''"
        :summaryPlural="$dropdown['summaryPlural'] ?? ''"
        :fullWidth="true"
    />
</div>
