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

    $showInactiveReasons = ((string) ($this->statusFilter ?? '')) === 'inactive'
        || in_array('inactive', $this->statusFilters ?? [], true);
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

    // Dim Wings when Office Type / Regional / Sub reload options.
    $wingDependsOn = array_values(array_filter([
        'officeType',
        $showRegionalOffice ? 'orgRegionalOfficeFilters' : null,
        $showSubOffice ? 'orgSubOfficeFilters' : null,
    ]));
    // Under-Wings loader only for Regional/Sub — Office Type has its own self-loader.
    $wingLoaderDependsOn = array_values(array_filter([
        $showRegionalOffice ? 'orgRegionalOfficeFilters' : null,
        $showSubOffice ? 'orgSubOfficeFilters' : null,
    ]));

    // Loader sits under the dependent (dependsOn parent). Immediate parent only per step.
    $row1OrgDropdowns = [
        [
            'label' => '',
            'wireModel' => 'orgWingFilters',
            'options' => $orgWingOptions,
            'placeholder' => __('All Wings'),
            'searchPlaceholder' => __('Search wings...'),
            'summarySingular' => __('wing'),
            'summaryPlural' => __('wings'),
            'dependsOn' => $wingDependsOn,
            'loaderDependsOn' => $wingLoaderDependsOn,
            // When HQ (no RO/SO), Wings has nothing to listen to for under-loader.
            'showUnderLoader' => $wingLoaderDependsOn !== [],
        ],
        [
            'label' => '',
            'wireModel' => 'orgSectionFilters',
            'options' => $orgSectionOptions,
            'placeholder' => __('All Directors'),
            'searchPlaceholder' => __('Search directors...'),
            'summarySingular' => __('director'),
            'summaryPlural' => __('directors'),
            'dependsOn' => ['orgWingFilters'],
        ],
        [
            'label' => '',
            'wireModel' => 'orgSubSection1Filters',
            'options' => $orgSubSection1Options,
            'placeholder' => __('All Deputy Directors'),
            'searchPlaceholder' => __('Search Deputy Directors...'),
            'summarySingular' => __('deputy director'),
            'summaryPlural' => __('deputy directors'),
            'dependsOn' => ['orgSectionFilters'],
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
            'dependsOn' => ['orgSubSection1Filters'],
        ],
        [
            'label' => '',
            'wireModel' => 'appointmentModeFilters',
            'options' => $appointmentModeOptions,
            'placeholder' => __('All Employment Types'),
            'searchPlaceholder' => __('Search Employment Types...'),
            'summarySingular' => __('employment type'),
            'summaryPlural' => __('employment types'),
            'dependsOn' => [],
        ],
        [
            'label' => '',
            'wireModel' => 'designationFilters',
            'options' => $designationOptions,
            'placeholder' => __('All Designations'),
            'searchPlaceholder' => __('Search Designations...'),
            'summarySingular' => __('designation'),
            'summaryPlural' => __('designations'),
            'dependsOn' => ['appointmentModeFilters'],
        ],
    ];

    $row3Dropdowns = [
        [
            'label' => '',
            'wireModel' => 'bpsBandFilters',
            'options' => $bpsBandOptions,
            'placeholder' => __('All BPS scales'),
            'searchPlaceholder' => __('Search BPS...'),
            'summarySingular' => __('BPS scale'),
            'summaryPlural' => __('BPS scales'),
            'dependsOn' => ['designationFilters'],
        ],
        [
            'label' => '',
            'wireModel' => 'qualificationFilters',
            'options' => $qualificationOptions,
            'placeholder' => __('All Education'),
            'searchPlaceholder' => __('Search education...'),
            'summarySingular' => __('qualification'),
            'summaryPlural' => __('qualifications'),
            'dependsOn' => [],
        ],
    ];

    $showClearAll = $this->showClearAllFilters();

@endphp

<div
    class="box-header hrms-ss-report-filters hrms-ea-report-filters flex flex-col gap-4 items-center w-full"
    x-data="hrmsEaCascadeLoaders()"
>
    <h5 class="box-title mb-0 w-full text-start">{{ __('Employee reports') }}</h5>

    {{-- Row 1 (4): Office type, (Regional|Sub when applicable), Wing/DG, Director, Deputy Director --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div @class(['hrms-ss-report-filters__dropdowns', $row1Class])>
            <div
                class="hrms-ss-report-filters__dd hrms-ea-cascade-dd"
                wire:key="ea-filter-officeType-{{ $officeType ?: 'all' }}"
            >
                <x-hrms.list-filter-dropdown
                    :options="array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions)"
                    wireModel="officeType"
                    :placeholder="__('All Office Types')"
                    :searchPlaceholder="__('Search Office Types...')"
                    :label="''"
                    :fullWidth="true"
                />
                {{-- Self-loader under Office Type only (not under Wings). --}}
                <x-hrms.field-loading-overlay wireTarget="officeType" class="hrms-ea-under-field-loader" />
            </div>

            @if ($showRegionalOffice)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => [
                        'label' => '',
                        'wireModel' => 'orgRegionalOfficeFilters',
                        'options' => $orgRegionalOfficeOptions,
                        'placeholder' => __('All regional offices'),
                        'searchPlaceholder' => __('Search regional offices...'),
                        'summarySingular' => __('regional office'),
                        'summaryPlural' => __('regional offices'),
                        // Dim only; under-field loader belongs on Wings.
                        'dependsOn' => ['officeType'],
                        'showUnderLoader' => false,
                    ],
                    'officeType' => $officeType,
                ])
            @endif

            @if ($showSubOffice)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => [
                        'label' => '',
                        'wireModel' => 'orgSubOfficeFilters',
                        'options' => $orgSubOfficeOptions,
                        'placeholder' => __('All sub offices'),
                        'searchPlaceholder' => __('Search sub offices...'),
                        'summarySingular' => __('sub office'),
                        'summaryPlural' => __('sub offices'),
                        'dependsOn' => ['officeType'],
                        'showUnderLoader' => false,
                    ],
                    'officeType' => $officeType,
                ])
            @endif

            @foreach ($row1OrgDropdowns as $dropdown)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => $dropdown,
                    'officeType' => $officeType,
                ])
            @endforeach
        </div>
    </div>

    {{-- Row 2 (3): Assistant Director, Employment type, Designation --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row3">
            @foreach ($row2Dropdowns as $dropdown)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => $dropdown,
                    'officeType' => $officeType,
                ])
            @endforeach
        </div>
    </div>

    {{-- Row 3 (2): BPS scale, Education --}}
    <div class="hrms-ss-report-filters__dropdowns-wrap w-full">
        <div class="hrms-ss-report-filters__dropdowns hrms-ss-report-filters__dropdowns--row2">
            @foreach ($row3Dropdowns as $dropdown)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => $dropdown,
                    'officeType' => $officeType,
                ])
            @endforeach
        </div>
    </div>

    {{-- Row 4: Status (single-select) (+ inactive reason when needed), Show fields, Clear all — no PDF/Excel --}}
    <div class="hrms-ss-report-filters__actions-wrap w-full pb-3">
        <div class="hrms-ss-report-filters__actions hrms-ea-report-filters__row3">
            <div class="hrms-ss-report-filters__dd hrms-ea-report-filters__row3-dd hrms-ea-cascade-dd">
                <x-hrms.list-filter-dropdown
                    :options="array_merge(
                        [['id' => '', 'name' => __('All statuses')]],
                        $statusCheckboxOptions
                    )"
                    wireModel="statusFilter"
                    :placeholder="__('All statuses')"
                    :searchPlaceholder="__('Search status...')"
                    :label="''"
                    :fullWidth="true"
                />
                {{-- Self-loader under Status only when Inactive is chosen. --}}
                <x-hrms.field-loading-overlay
                    wireTarget="statusFilter"
                    :onlyValues="['inactive']"
                    class="hrms-ea-under-field-loader"
                />
            </div>

            @if ($showInactiveReasons)
                @include('filament.pages.hrms-reports.partials.employee-analytics-filter-multiselect', [
                    'dropdown' => [
                        'label' => '',
                        'wireModel' => 'inactiveReasonFilters',
                        'options' => $inactiveReasonOptions,
                        'placeholder' => __('All inactive reasons'),
                        'searchPlaceholder' => __('Search inactive reasons...'),
                        'summarySingular' => __('inactive reason'),
                        'summaryPlural' => __('inactive reasons'),
                        'dependsOn' => ['statusFilter'],
                        'showUnderLoader' => false,
                        'ddClass' => 'hrms-ss-report-filters__dd hrms-ea-report-filters__row3-dd',
                    ],
                    'officeType' => $officeType,
                ])
            @endif

            <button
                type="button"
                wire:click="showFieldsPanel"
                wire:loading.delay.none.attr="disabled"
                wire:target="showFieldsPanel"
                class="ti-btn ti-btn-sm ti-btn-primary btn-wave hrms-list-filter-action-btn shrink-0"
            >
                <i class="ri-layout-column-line me-1" wire:loading.delay.none.remove wire:target="showFieldsPanel"></i>
                <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="showFieldsPanel"></i>
                <span wire:loading.delay.none.remove wire:target="showFieldsPanel">{{ __('Show fields') }}</span>
                <span wire:loading.delay.none wire:target="showFieldsPanel">{{ __('Loading…') }}</span>
            </button>

            @if ($showClearAll)
                <button
                    type="button"
                    wire:click="resetFilters"
                    wire:loading.delay.none.attr="disabled"
                    wire:target="resetFilters"
                    class="ti-btn ti-btn-sm ti-btn-outline-secondary btn-wave hrms-list-filter-action-btn shrink-0"
                >
                    <i class="ri-refresh-line me-1" wire:loading.delay.none.remove wire:target="resetFilters"></i>
                    <i class="ri-loader-4-line animate-spin me-1" wire:loading.delay.none wire:target="resetFilters"></i>
                    <span wire:loading.delay.none.remove wire:target="resetFilters">{{ __('Clear all') }}</span>
                    <span wire:loading.delay.none wire:target="resetFilters">{{ __('Clearing…') }}</span>
                </button>
            @endif
        </div>
    </div>
</div>

{{-- Paint under-dependent loaders immediately on parent select (before Livewire wire:loading). --}}
<script>
    window.hrmsEaCascadeLoaders = window.hrmsEaCascadeLoaders || function hrmsEaCascadeLoaders() {
        return {
            init() {
                const root = this.$el;

                const showForSource = (source) => {
                    if (! source) {
                        return;
                    }

                    root.querySelectorAll('[data-ea-cascade-listen]').forEach((el) => {
                        const listen = String(el.getAttribute('data-ea-cascade-listen') || '')
                            .split(',')
                            .map((s) => s.trim())
                            .filter(Boolean);

                        if (! listen.includes(String(source))) {
                            return;
                        }

                        el.style.setProperty('display', 'flex');
                        el.dataset.eaCascadePending = '1';
                    });
                };

                const hidePending = () => {
                    root.querySelectorAll('[data-ea-cascade-listen]').forEach((el) => {
                        if (el.dataset.eaCascadePending !== '1') {
                            return;
                        }
                        el.style.display = 'none';
                        delete el.dataset.eaCascadePending;
                    });
                };

                root.addEventListener('hrms-cascade-select', (event) => {
                    showForSource(event?.detail?.wireModel || '');
                });

                if (window.Livewire && typeof Livewire.hook === 'function') {
                    Livewire.hook('request', ({ succeed, fail }) => {
                        succeed(hidePending);
                        fail(hidePending);
                    });
                }
            },
        };
    };
</script>
