{{-- Create employee — Visit-style two tabs: Personal information → Employment Detail --}}
@php
    use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;

    $listUrl = $listUrl ?? '#';
    $sectionLabel = $sectionLabel ?? __('Employees');
    $formId = 'hrms-employee-create-form';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [];
    $personalRequiredFields = method_exists($this, 'getRequiredPersonalFormFieldsForMissing')
        ? $this->getRequiredPersonalFormFieldsForMissing()
        : [];
    $formWireKey = 'create';
    $createTab = $this->createTab ?? CreateHrmsEmployee::CREATE_TAB_PERSONAL;
    $createTabs = [
        [
            'slug' => CreateHrmsEmployee::CREATE_TAB_PERSONAL,
            'label' => __('Personal information'),
            'icon' => 'ri-user-line',
        ],
        [
            'slug' => CreateHrmsEmployee::CREATE_TAB_EMPLOYMENT,
            'label' => __('Employment Detail'),
            'icon' => 'ri-briefcase-4-line',
        ],
    ];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-employee-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Create</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>Back
                    </a>
                </div>
            </div>

            @php
                $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
            @endphp
            @if (! empty($hrmsFormErrors))
                <div class="mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                    <p class="font-semibold mb-0">Please fix the following errors:</p>
                    <ul class="mt-2 list-inside list-disc text-sm mb-0">
                        @foreach ($hrmsFormErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Compact tab nav (Visit Details / Organization pattern) --}}
            <div class="grid grid-cols-12 gap-2 mb-1">
                <div class="col-span-12">
                    <div class="box mb-3">
                        <div class="box-body py-2">
                            <nav
                                aria-label="{{ __('Employee create steps') }}"
                                class="flex flex-wrap items-center gap-x-2 gap-y-2 sm:gap-x-6 rtl:space-x-reverse"
                                role="tablist"
                                id="hrms-employee-create-tabs"
                            >
                                @foreach($createTabs as $tabItem)
                                    @php
                                        $isActiveTab = $createTab === ($tabItem['slug'] ?? null);
                                    @endphp
                                    <button
                                        type="button"
                                        wire:click="setActiveCreateTab(@js($tabItem['slug']))"
                                        wire:loading.attr="disabled"
                                        wire:target="setActiveCreateTab,goToEmploymentTab,goToPersonalTab"
                                        class="py-2 px-1 inline-flex items-center gap-1 text-sm whitespace-nowrap border-b-[3px] transition-colors {{ $isActiveTab ? 'border-primary text-primary font-semibold' : 'border-transparent text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary' }}"
                                        role="tab"
                                        aria-selected="{{ $isActiveTab ? 'true' : 'false' }}"
                                    >
                                        @if(filled($tabItem['icon'] ?? null))
                                            <i class="{{ $tabItem['icon'] }} me-1" aria-hidden="true"></i>
                                        @endif
                                        {{ $tabItem['label'] }}
                                    </button>
                                @endforeach
                            </nav>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6 mt-0 -mt-2">
                <div class="col-span-12">
                    <div class="relative">
                        <form
                            id="{{ $formId }}"
                            wire:key="hrms-employee-create-{{ $formWireKey }}"
                            wire:submit="create"
                            novalidate
                            x-data="hrmsEmployeeCreateForm(@js($formId), @js($requiredFields), @js($personalRequiredFields))"
                            x-init="init()"
                        >
                            @include('filament.resources.hrms.employees.employee-form-fields')
                        </form>

                        {{-- Single tab-switch overlay (Visit / Organization pattern) — stays on one container --}}
                        <div
                            wire:loading.flex
                            wire:target="setActiveCreateTab,goToEmploymentTab,goToPersonalTab"
                            class="absolute inset-0 flex items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-[1105] pointer-events-auto rounded-sm"
                            aria-live="polite"
                            aria-busy="true"
                        >
                            <div class="flex flex-col items-center gap-2 rounded-md bg-white dark:bg-bodybg px-5 py-3 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                <span
                                    class="inline-block size-10 shrink-0 rounded-full border-[3px] border-primary/20 border-t-primary animate-spin motion-reduce:animate-none motion-reduce:border-t-primary/40"
                                    role="status"
                                    aria-label="{{ __('Loading form section') }}"
                                ></span>
                                <span class="text-sm font-semibold">{{ __('Loading…') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.employees.partials.family-members-editor-script')
</div>

<script>
    window.hrmsEmployeeCreateForm = window.hrmsEmployeeCreateForm || function hrmsEmployeeCreateForm(formId, requiredFields, personalRequiredFields) {
        formId = formId || 'hrms-form';
        requiredFields = requiredFields || {};
        personalRequiredFields = personalRequiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsEmployeeCreateForm');
            return {
                isFormValid: true,
                isPersonalFormValid: true,
                missingFieldLabels: [],
                missingPersonalFieldLabels: [],
                getMissingFieldLabels() { return []; },
                getMissingPersonalFieldLabels() { return []; },
                init() {},
            };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            personalRequiredFields: personalRequiredFields,
            datasetGuard: 'hrmsEmployeeCreateFormBound',
            commitHookKey: '__hrmsEmployeeCreateFormCommitHook',
            formIdsForCommit: ["hrms-employee-create-form"],
            isFieldRequired: function (key, data) {
                if (key === 'spouseDepartment') {
                    return data && data.maritalStatus === 'married' && data.spouseInService === 'yes';
                }
                if (key === 'dualNationalityCountry') {
                    return data && data.dualNationality === 'yes';
                }
                if (key === 'deputationTermNumber' || key === 'deputationFileNo') {
                    return data && String(data.firstTimePostingInNavttc ?? '') === 'no';
                }
                return true;
            },
        });
    };
</script>
