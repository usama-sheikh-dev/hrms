{{-- Employee Analytics filters — sanctioned-strength report filter layout (no PDF/Excel). --}}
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
    $showOfficeBranch = $showRegionalOffice || $showSubOffice;

    // Row 1 default: Office type + Wing/DG + Director + Deputy Director (4).
    // When RO/SO is selected, insert Regional or Sub after Office type (5).
    $row1Class = $showOfficeBranch
        ? 'hrms-ss-report-filters__dropdowns--row5'
        : 'hrms-ss-report-filters__dropdowns--row4';

    $row1OrgDropdowns = [
        [
            'label' => '',
            'wireModel' => 'orgWingFilters',
            'options' => $orgWingOptions,
            'placeholder' => __('All wings'),
            'searchPlaceholder' => __('Search wings...'),
            'summarySingular' => __('wing'),
            'summaryPlural' => __('wings'),
        ],
        [
            'label' => '',
            'wireModel' => 'orgSectionFilters',
            'options' => $orgSectionOptions,
            'placeholder' => __('All Directors'),
            'searchPlaceholder' => __('Search directors...'),
            'summarySingular' => __('director'),
            'summaryPlural' => __('directors'),
        ],
        [
            'label' => '',
            'wireModel' => 'orgSubSection1Filters',
            'options' => $orgSubSection1Options,
            'placeholder' => __('All Deputy Directors'),
            'searchPlaceholder' => __('Search Deputy Directors...'),
            'summarySingular' => __('deputy director'),
            'summaryPlural' => __('deputy directors'),
        ],
    ];

    $row2Dropdowns = [
        [
            'label' => '',
            'wireModel' => 'orgSubSection2Filters',
            'options' => $orgSubSection2Options,
            'placeholder' => __('All Assistant Directors'),
            'searchPlaceholder' => __('Search Assistant Directors...'),
            'summarySingular' => __('assistant director'),
            'summaryPlural' => __('assistant directors'),
        ],
        [
            'label' => '',
            'wireModel' => 'appointmentModeFilters',
            'options' => $appointmentModeOptions,
            'placeholder' => __('All Employment Types'),
            'searchPlaceholder' => __('Search Employment Types...'),
            'summarySingular' => __('employment type'),
            'summaryPlural' => __('employment types'),
        ],
        [
            'label' => '',
            'wireModel' => 'designationFilters',
            'options' => $designationOptions,
            'placeholder' => __('All Designations'),
            'searchPlaceholder' => __('Search Designations...'),
            'summarySingular' => __('designation'),
            'summaryPlural' => __('designations'),
        ],
    ];

    // Row 3 (2): BPS + Education by default; when inactive is selected, keep Status+inactive on the button row.
    $row3Dropdowns = [
        [
            'label' => '',
            'wireModel' => 'bpsBandFilters',
            'options' => $bpsBandOptions,
            'placeholder' => __('All BPS scales'),
            'searchPlaceholder' => __('Search BPS...'),
            'summarySingular' => __('BPS scale'),
            'summaryPlural' => __('BPS scales'),
        ],
        [
            'label' => '',
            'wireModel' => 'qualificationFilters',
            'options' => $qualificationOptions,
            'placeholder' => __('All Education'),
            'searchPlaceholder' => __('Search education...'),
            'summarySingular' => __('qualification'),
            'summaryPlural' => __('qualifications'),
        ],
    ];

    $statusDropdown = [
        'label' => '',
        'wireModel' => 'statusFilters',
        'options' => $statusCheckboxOptions,
        'placeholder' => __('All statuses'),
        'searchPlaceholder' => __('Search status...'),
        'summarySingular' => __('status'),
        'summaryPlural' => __('statuses'),
    ];
@endphp

<div class="box-header hrms-ss-report-filters hrms-ea-report-filters flex flex-col gap-4 items-center w-full">
    <h5 class="box-title mb-0 w-full text-start">{{ __('Employee reports') }}</h5>

    {{-- Row 1 (4): Office type, (Regional|Sub when applicable), Wing/DG, Director, Deputy Director --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div @class(['hrms-ss-report-filters__dropdowns', $row1Class])>
            <div class="hrms-ss-report-filters__dd" wire:key="ea-filter-officeType-{{ $officeType ?: 'all' }}">
                <x-hrms.list-filter-dropdown
                    :options="array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions)"
                    wireModel="officeType"
                    :placeholder="__('All Office Types')"
                    :searchPlaceholder="__('Search Office Types...')"
                    :label="''"
                    :fullWidth="true"
                />
            </div>

            @if ($showRegionalOffice)
                <div class="hrms-ss-report-filters__dd">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                        'dropdown' => [
                            'label' => '',
                            'wireModel' => 'orgRegionalOfficeFilters',
                            'options' => $orgRegionalOfficeOptions,
                            'placeholder' => __('All regional offices'),
                            'searchPlaceholder' => __('Search regional offices...'),
                            'summarySingular' => __('regional office'),
                            'summaryPlural' => __('regional offices'),
                        ],
                        'officeType' => $officeType,
                    ])
                </div>
            @endif

            @if ($showSubOffice)
                <div class="hrms-ss-report-filters__dd">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                        'dropdown' => [
                            'label' => '',
                            'wireModel' => 'orgSubOfficeFilters',
                            'options' => $orgSubOfficeOptions,
                            'placeholder' => __('All sub offices'),
                            'searchPlaceholder' => __('Search sub offices...'),
                            'summarySingular' => __('sub office'),
                            'summaryPlural' => __('sub offices'),
                        ],
                        'officeType' => $officeType,
                    ])
                </div>
            @endif

            @foreach ($row1OrgDropdowns as $dropdown)
                <div class="hrms-ss-report-filters__dd">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                        'dropdown' => $dropdown,
                        'officeType' => $officeType,
                    ])
                </div>
            @endforeach
        </div>
    </div>

    {{-- Row 2 (3): Assistant Director, Employment type, Designation --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row3">
            @foreach ($row2Dropdowns as $dropdown)
                <div class="hrms-ss-report-filters__dd">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                        'dropdown' => $dropdown,
                        'officeType' => $officeType,
                    ])
                </div>
            @endforeach
        </div>
    </div>

    {{-- Row 3 (2): BPS scale, Education --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row2">
            @foreach ($row3Dropdowns as $dropdown)
                <div class="hrms-ss-report-filters__dd">
                    @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                        'dropdown' => $dropdown,
                        'officeType' => $officeType,
                    ])
                </div>
            @endforeach
        </div>
    </div>

    {{-- Row 4: Status (+ inactive reason when needed), Show fields, Clear all — no PDF/Excel --}}
    <div class="hrms-ss-report-filters__actions-wrap w-full">
        <div class="hrms-ss-report-filters__actions hrms-ea-report-filters__row3">
            <div class="hrms-ss-report-filters__dd hrms-ea-report-filters__row3-dd">
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => $statusDropdown,
                    'officeType' => $officeType,
                ])
            </div>

            @if ($showInactiveReasons)
                <div class="hrms-ss-report-filters__dd hrms-ea-report-filters__row3-dd" wire:key="ea-filter-inactiveReasonFilters">
                    <x-hrms.list-filter-multiselect
                        :options="$inactiveReasonOptions"
                        wireModel="inactiveReasonFilters"
                        :placeholder="__('All inactive reasons')"
                        :searchPlaceholder="__('Search inactive reasons...')"
                        :label="''"
                        :summarySingular="__('inactive reason')"
                        :summaryPlural="__('inactive reasons')"
                        :fullWidth="true"
                    />
                </div>
            @endif

            <button
                type="button"
                wire:click="showFieldsPanel"
                wire:loading.attr="disabled"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn shrink-0"
            >
                <i class="ri-layout-column-line me-1"></i>{{ __('Show fields') }}
            </button>

            <button
                type="button"
                wire:click="resetFilters"
                wire:loading.attr="disabled"
                class="ti-btn ti-btn-sm ti-btn-secondary btn-wave hrms-list-filter-action-btn shrink-0"
            >
                <i class="ri-refresh-line me-1"></i>{{ __('Clear all') }}
            </button>
        </div>
    </div>
</div>
