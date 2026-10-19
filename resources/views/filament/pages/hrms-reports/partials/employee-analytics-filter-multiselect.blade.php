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
    $showBesideLoader = $dependsOnTarget !== '';
    $ddClass = $dropdown['ddClass'] ?? 'hrms-ss-report-filters__dd';
@endphp
<div
    @class([$ddClass, 'hrms-ea-cascade-dd'])
    @if ($dependsOnTarget !== '')
        wire:loading.delay.none.class="hrms-ea-cascade-dd--loading"
        wire:target="{{ $dependsOnTarget }}"
    @endif
>
    <div class="hrms-ea-cascade-dd__row">
        <div
            @class(['hrms-ea-cascade-dd__control', 'min-w-0' => $showBesideLoader, 'w-full' => ! $showBesideLoader])
            @if ($dependsOnTarget !== '')
                wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                wire:target="{{ $dependsOnTarget }}"
            @endif
        >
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
        </div>

        {{-- Loader beside this dependent dropdown while a parent selection reloads its options --}}
        @if ($showBesideLoader)
            <div
                data-hrms-cascade-loader
                data-ea-cascade-listen="{{ $dependsOnTarget }}"
                wire:loading.delay.none.flex
                wire:target="{{ $dependsOnTarget }}"
                class="hrms-ea-cascade-loader-beside items-center gap-1 text-primary shrink-0"
                style="display: none;"
                role="status"
                aria-live="polite"
            >
                <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                <span class="text-xs font-medium whitespace-nowrap">{{ __('Loading…') }}</span>
            </div>
        @endif
    </div>
</div>
