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

    // Wings loader only when Regional/Sub selection reloads options (Office Type uses its own self-loader).
    $wingDependsOn = array_values(array_filter([
        $showRegionalOffice ? 'orgRegionalOfficeFilters' : null,
        $showSubOffice ? 'orgSubOfficeFilters' : null,
    ]));

    $row1OrgDropdowns = [
        [
            'label' => '',
            'wireModel' => 'orgWingFilters',
            'options' => $orgWingOptions,
            'placeholder' => __('All wings'),
            'searchPlaceholder' => __('Search wings...'),
            'summarySingular' => __('wing'),
            'summaryPlural' => __('wings'),
            'dependsOn' => $wingDependsOn,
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
            // Immediate parent only — otherwise Wing selection lights DD + AD too.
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
                wire:loading.delay.none.class="hrms-ea-cascade-dd--loading"
                wire:target="officeType"
            >
                <div class="hrms-ea-cascade-dd__row">
                    <div
                        class="hrms-ea-cascade-dd__control w-full"
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="officeType"
                    >
                        <x-hrms.list-filter-dropdown
                            :options="array_merge([['id' => '', 'name' => __('All Office Types')]], $officeTypeOptions)"
                            wireModel="officeType"
                            :placeholder="__('All Office Types')"
                            :searchPlaceholder="__('Search Office Types...')"
                            :label="''"
                            :fullWidth="true"
                        />
                    </div>
                    <div
                        data-ea-self-loader="officeType"
                        wire:loading.delay.none.flex
                        wire:target="officeType"
                        class="hrms-ea-cascade-loader-beside items-center gap-1 text-primary shrink-0"
                        style="display: none;"
                        role="status"
                        aria-live="polite"
                    >
                        <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                        <span class="text-xs font-medium whitespace-nowrap">{{ __('Loading…') }}</span>
                    </div>
                </div>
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
                        'dependsOn' => [],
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
                        'dependsOn' => [],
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
            <div
                class="hrms-ss-report-filters__dd hrms-ea-report-filters__row3-dd hrms-ea-cascade-dd"
                wire:loading.delay.none.class="hrms-ea-cascade-dd--loading"
                wire:target="statusFilter"
            >
                <div class="hrms-ea-cascade-dd__row">
                    <div
                        class="hrms-ea-cascade-dd__control w-full"
                        wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                        wire:target="statusFilter"
                    >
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
                    </div>
                    <div
                        data-ea-self-loader="statusFilter"
                        wire:loading.delay.none.flex
                        wire:target="statusFilter"
                        class="hrms-ea-cascade-loader-beside items-center gap-1 text-primary shrink-0"
                        style="display: none;"
                        role="status"
                        aria-live="polite"
                    >
                        <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                        <span class="text-xs font-medium whitespace-nowrap">{{ __('Loading…') }}</span>
                    </div>
                </div>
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
                        'dependsOn' => [],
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
        </div>
    </div>
</div>

{{-- Cascade loaders (kept out of HTML attributes to avoid quote breakage). --}}
<script>
    window.hrmsEaCascadeLoaders = window.hrmsEaCascadeLoaders || function hrmsEaCascadeLoaders() {
        return {
            init() {
                const root = this.$el;
                // These two single-selects show a loader on themselves only (not on dependents).
                const selfLoaderSources = new Set(['officeType', 'statusFilter']);

                const markPending = (el) => {
                    el.style.setProperty('display', 'flex');
                    el.dataset.eaCascadePending = '1';
                    el.closest('.hrms-ea-cascade-dd')?.classList.add('hrms-ea-cascade-dd--loading');
                };

                const showForSource = (source) => {
                    if (! source) {
                        return;
                    }

                    if (selfLoaderSources.has(String(source))) {
                        root.querySelectorAll('[data-ea-self-loader="' + source + '"]').forEach(markPending);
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

                        markPending(el);
                    });
                };

                const hidePending = () => {
                    root.querySelectorAll('[data-ea-cascade-listen], [data-ea-self-loader]').forEach((el) => {
                        if (el.dataset.eaCascadePending !== '1') {
                            return;
                        }
                        el.style.display = 'none';
                        delete el.dataset.eaCascadePending;
                        el.closest('.hrms-ea-cascade-dd')?.classList.remove('hrms-ea-cascade-dd--loading');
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
