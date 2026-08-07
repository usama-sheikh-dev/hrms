@props([
    'officeTypeOptions' => [],
    'orgRegionalOfficeOptions' => [],
    'orgSubOfficeOptions' => [],
    'orgWingOptions' => [],
    'orgSectionOptions' => [],
    'orgSubSection1Options' => [],
    'orgSubSection2Options' => [],
    'designationOptions' => [],
    'bpsBandOptions' => [],
    'appointmentModeOptions' => [],
    'qualificationOptions' => [],
    'statusCheckboxOptions' => [],
    'inactiveReasonCheckboxOptions' => [],
])

@php
    use App\Models\HrmsInactiveReason;
    use App\Support\HrmsOfficeScope;

    $showInactiveReasons = in_array('inactive', $this->statusFilters ?? [], true);
    $inactiveReasonOptions = $inactiveReasonCheckboxOptions !== []
        ? $inactiveReasonCheckboxOptions
        : HrmsInactiveReason::checkboxOptions();

    $officeType = (string) ($this->officeType ?? '');
    $showRegionalOffice = $officeType === HrmsOfficeScope::REGIONAL_OFFICE;
    $showSubOffice = $officeType === HrmsOfficeScope::SUB_OFFICE;

    // Fixed filter order — Regional / Sub office are conditional on Office type.
    $allDropdowns = [];

    if ($showRegionalOffice) {
        $allDropdowns[] = [
            'label' => __('Regional office'),
            'wireModel' => 'orgRegionalOfficeFilters',
            'options' => $orgRegionalOfficeOptions,
            'placeholder' => __('All regional offices'),
            'searchPlaceholder' => __('Search regional offices...'),
        ];
    }

    if ($showSubOffice) {
        $allDropdowns[] = [
            'label' => __('Sub office'),
            'wireModel' => 'orgSubOfficeFilters',
            'options' => $orgSubOfficeOptions,
            'placeholder' => __('All sub offices'),
            'searchPlaceholder' => __('Search sub offices...'),
        ];
    }

    $allDropdowns = array_merge($allDropdowns, [
        [
            'label' => __('Wing / DG'),
            'wireModel' => 'orgWingFilters',
            'options' => $orgWingOptions,
            'placeholder' => __('All wings'),
            'searchPlaceholder' => __('Search wings...'),
        ],
        [
            'label' => __('Section / Director'),
            'wireModel' => 'orgSectionFilters',
            'options' => $orgSectionOptions,
            'placeholder' => __('All sections'),
            'searchPlaceholder' => __('Search sections...'),
        ],
        [
            'label' => __('Deputy Director (DD)'),
            'wireModel' => 'orgSubSection1Filters',
            'options' => $orgSubSection1Options,
            'placeholder' => __('All DD'),
            'searchPlaceholder' => __('Search DD...'),
        ],
        [
            'label' => __('Assistant Director (AD)'),
            'wireModel' => 'orgSubSection2Filters',
            'options' => $orgSubSection2Options,
            'placeholder' => __('All AD'),
            'searchPlaceholder' => __('Search AD...'),
        ],
        [
            'label' => __('Designation'),
            'wireModel' => 'designationFilters',
            'options' => $designationOptions,
            'placeholder' => __('All designations'),
            'searchPlaceholder' => __('Search designations...'),
        ],
        [
            'label' => __('BPS scale'),
            'wireModel' => 'bpsBandFilters',
            'options' => $bpsBandOptions,
            'placeholder' => __('All BPS scales'),
            'searchPlaceholder' => __('Search BPS...'),
        ],
        [
            'label' => __('Employment type'),
            'wireModel' => 'appointmentModeFilters',
            'options' => $appointmentModeOptions,
            'placeholder' => __('All employment types'),
            'searchPlaceholder' => __('Search employment types...'),
        ],
        [
            'label' => __('Status'),
            'wireModel' => 'statusFilters',
            'options' => $statusCheckboxOptions,
            'placeholder' => __('All statuses'),
            'searchPlaceholder' => __('Search status...'),
        ],
        [
            'label' => __('Education'),
            'wireModel' => 'qualificationFilters',
            'options' => $qualificationOptions,
            'placeholder' => __('All education / qualifications'),
            'searchPlaceholder' => __('Search education...'),
        ],
    ]);
@endphp

<div class="hrms-workforce-analytics-filters">
    <x-hrms.list-box-header :title="__('Employee reports')" layout="stacked-toolbar" class="overflow-visible border-b border-slate-200 pb-0" />

    <div class="hrms-employee-advanced-search bg-slate-50/70">
        <div class="hrms-employee-advanced-search__body px-4 py-4 md:px-5 md:py-5 space-y-5">
            <div class="hrms-employee-advanced-search__grid">
                <x-hrms.list-filter-dropdown
                    :options="array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions)"
                    wireModel="officeType"
                    :placeholder="__('All Office Types')"
                    :searchPlaceholder="__('Search Office Types...')"
                    :label="__('Office type')"
                    :fullWidth="true"
                />

                @foreach($allDropdowns as $dropdown)
                    @php
                        // Remount Alpine when cascade parents or option catalogs change.
                        $optionsKey = md5(json_encode($dropdown['options'] ?? []));
                        $cascadeKey = match ($dropdown['wireModel']) {
                            'orgWingFilters' => $officeType.'|'.md5(json_encode([
                                $this->orgRegionalOfficeFilters ?? [],
                                $this->orgSubOfficeFilters ?? [],
                            ])),
                            'orgSectionFilters' => md5(json_encode($this->orgWingFilters ?? [])),
                            'orgSubSection1Filters' => md5(json_encode($this->orgSectionFilters ?? [])),
                            'orgSubSection2Filters' => md5(json_encode($this->orgSubSection1Filters ?? [])),
                            'designationFilters' => md5(json_encode([
                                $this->orgWingFilters ?? [],
                                $this->orgSectionFilters ?? [],
                                $this->orgSubSection1Filters ?? [],
                                $this->orgSubSection2Filters ?? [],
                                $this->appointmentModeFilters ?? [],
                            ])),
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
                            :fullWidth="true"
                        />
                    </div>

                    @if($dropdown['wireModel'] === 'statusFilters' && $showInactiveReasons)
                        <div wire:key="ea-filter-inactiveReasonFilters">
                            <x-hrms.list-filter-multiselect
                                :options="$inactiveReasonOptions"
                                wireModel="inactiveReasonFilters"
                                :placeholder="__('All inactive reasons')"
                                :searchPlaceholder="__('Search inactive reasons...')"
                                :label="__('Inactive reason')"
                                :fullWidth="true"
                            />
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                <button
                    type="button"
                    wire:click="resetFilters"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-refresh-line me-1"></i>{{ __('Clear all') }}
                </button>
                <button
                    type="button"
                    wire:click="showFieldsPanel"
                    wire:loading.attr="disabled"
                    class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn"
                >
                    <i class="ri-layout-column-line me-1"></i>{{ __('Show fields') }}
                </button>
            </div>
        </div>
    </div>
</div>
