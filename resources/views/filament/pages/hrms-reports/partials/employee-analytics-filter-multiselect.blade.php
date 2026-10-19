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

    // Narrower parent list for under-field loader (dim can still use full dependsOn).
    $loaderDependsOn = $dropdown['loaderDependsOn'] ?? $dependsOn;
    if (is_string($loaderDependsOn) && $loaderDependsOn !== '') {
        $loaderDependsOn = array_values(array_filter(array_map('trim', explode(',', $loaderDependsOn))));
    } else {
        $loaderDependsOn = array_values(array_filter((array) $loaderDependsOn));
    }
    $loaderDependsOnTarget = implode(',', $loaderDependsOn);

    $ddClass = $dropdown['ddClass'] ?? 'hrms-ss-report-filters__dd';
    $wireModel = (string) ($dropdown['wireModel'] ?? '');
    $showUnderLoader = array_key_exists('showUnderLoader', $dropdown)
        ? (bool) $dropdown['showUnderLoader']
        : ($loaderDependsOnTarget !== '');
@endphp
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

    @if ($showUnderLoader && $loaderDependsOnTarget !== '')
        <div
            data-hrms-cascade-loader
            data-ea-cascade-listen="{{ $loaderDependsOnTarget }}"
            wire:loading.delay.none.flex
            wire:target="{{ $loaderDependsOnTarget }}"
            class="hrms-ea-under-field-loader items-center gap-2 text-primary"
            style="display: none;"
            role="status"
            aria-live="polite"
        >
            <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
            <span>{{ __('Loading…') }}</span>
        </div>
    @endif
</div>
