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

    $dependsOn = $dropdown['dependsOn'] ?? [];
    if (is_string($dependsOn) && $dependsOn !== '') {
        $dependsOn = array_values(array_filter(array_map('trim', explode(',', $dependsOn))));
    } else {
        $dependsOn = array_values(array_filter((array) $dependsOn));
    }
    $dependsOnTarget = implode(',', $dependsOn);
    $ddClass = $dropdown['ddClass'] ?? 'hrms-ss-report-filters__dd';
    $cascadeLoader = (bool) ($dropdown['cascadeLoader'] ?? false);
    $wireModel = (string) ($dropdown['wireModel'] ?? '');
@endphp
{{-- Same pattern as posting form: Loading… under the field you change; dependents only dim. --}}
<div @class([$ddClass, 'hrms-ea-cascade-dd'])>
    <div
        @if ($dependsOnTarget !== '')
            wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
            wire:target="{{ $dependsOnTarget }}"
        @endif
    >
        <div wire:key="ea-filter-{{ $wireModel }}-{{ $cascadeKey }}-{{ $optionsKey }}">
            <x-hrms.list-filter-multiselect
                :options="$dropdown['options']"
                :wireModel="$wireModel"
                :placeholder="$dropdown['placeholder']"
                :searchPlaceholder="$dropdown['searchPlaceholder']"
                :label="$dropdown['label']"
                :summarySingular="$dropdown['summarySingular'] ?? ''"
                :summaryPlural="$dropdown['summaryPlural'] ?? ''"
                :fullWidth="true"
            />
        </div>
    </div>

    @if ($cascadeLoader && $wireModel !== '')
        <x-hrms.field-loading-overlay :wireTarget="$wireModel" class="hrms-ea-under-field-loader" />
    @endif
</div>
