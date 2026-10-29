@php
    $isHospitalRegistration = ($moduleKey ?? null) === 'hospital_registration';
    $isMedicalReimbursementModule = ($moduleKey ?? null) === 'medical_reimbursement';
    $isHouseRequisitionModule = ($moduleKey ?? null) === 'house_requisition';
    $budgetBalanceModule = $isMedicalReimbursementModule || $isHouseRequisitionModule;
    $moduleBudgetBalance = $isMedicalReimbursementModule
        ? ($this->medicalBudgetStatus['balance'] ?? null)
        : ($isHouseRequisitionModule ? ($this->houseBudgetStatus['balance'] ?? null) : null);
    $houseRemainingPeriod = $isHouseRequisitionModule
        ? trim((string) ($this->houseRequisitionForm['remainingPeriodOfDeputationService'] ?? ''))
        : '';
    $houseRemainingPeriod = $houseRemainingPeriod !== '' ? $houseRemainingPeriod : null;
@endphp
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            @unless($isHospitalRegistration)
                <x-reusable-page-breadcrumb
                    :current="$pageLabel"
                    :section-label="$sectionLabel"
                    :section-url="$listUrl"
                    :parent-label="$moreLabel ?? __('More actions')"
                    :parent-url="$moreUrl ?? null"
                    class="!mb-3"
                >
                    <x-slot name="actions">
                        <x-hrms.view-page-actions
                            :view-url="$viewUrl ?? null"
                            :edit-url="$editUrl ?? null"
                            :list-url="$moreUrl ?? $listUrl"
                        />
                    </x-slot>
                </x-reusable-page-breadcrumb>
            @else
                <div class="flex items-center justify-end mb-3">
                    <a href="{{ $listUrl }}" class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
                    </a>
                </div>
            @endunless

            @if(filled($this->alertMessage ?? null))
                <x-alert
                    type="{{ $this->alertType ?? '' }}"
                    :message="$this->alertMessage ?? ''"
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            @unless($isHospitalRegistration)
                {{-- Medical / House: allow Livewire to refresh Balance / remaining period after save; other modules stay static. --}}
                @php
                    // Remount header when module epoch changes so OPS / Time Scale / Charge chips stay fresh.
                    $moduleHeaderEpoch = (int) ($moduleEpoch ?? 0);
                @endphp
                <div
                    @if($budgetBalanceModule || $isHouseRequisitionModule)
                        wire:key="hrms-employee-module-header-budget-e{{ $moduleHeaderEpoch }}-b{{ (string) ($moduleBudgetBalance ?? '') }}-r{{ (string) ($houseRemainingPeriod ?? '') }}"
                    @else
                        wire:key="hrms-employee-module-header-e{{ $moduleHeaderEpoch }}"
                    @endif
                >
                    @include('filament.resources.hrms.employees.partials.employee-record-header', [
                        'employee' => $employee,
                        'headingName' => $headingName ?? null,
                        'placementSteps' => $placementSteps ?? null,
                        'placementPath' => $placementPath ?? null,
                        'wingLabel' => $wingLabel ?? null,
                        'upperHierarchyPath' => $upperHierarchyPath ?? null,
                        'recordLabel' => $moduleTitle,
                        'budgetBalance' => $moduleBudgetBalance,
                        'remainingPeriodOfDeputationService' => $houseRemainingPeriod,
                    ])
                </div>
            @endunless

            <div @class(['hrms-employee-view-sections', 'mt-4' => ! $isHospitalRegistration])>
                @if($isHospitalRegistration)
                    @include('filament.resources.hrms.employees.partials.hospital-registration-action-modal', [
                        'dedicatedPage' => true,
                    ])
                @else
                    @php
                        // Create-only More: View (existing) and Create (append) are separate cards.
                        $createOnlyModule = (bool) ($this->employeeModuleCreateOnly ?? false);
                        $moduleViewOnly = (bool) ($this->employeeModuleViewOnly ?? $employeeModuleViewOnly ?? false);
                        $existingViewType = match ((string) $moduleKey) {
                            'documents' => 'documents',
                            'education_training' => 'training',
                            'service_records' => 'service_records',
                            'posting' => 'posting',
                            'deputation' => 'deputation',
                            'disciplinary' => 'disciplinary',
                            'charges' => 'charges',
                            'promotion' => 'promotion',
                            'time_scale' => 'time_scale',
                            'death_case' => 'death_case',
                            'medical_reimbursement' => 'medical_reimbursement',
                            'house_requisition' => 'house_requisition',
                            default => null,
                        };
                        // Always show View Records (even when empty) above Add new Record for these modules.
                        $showModuleExistingView = $createOnlyModule
                            && filled($existingViewType)
                            && isset($employee);
                        $showSectionHeadings = $showModuleExistingView && ! $moduleViewOnly;
                        $showAddForm = ! $moduleViewOnly;
                    @endphp

                    @if($showModuleExistingView)
                        <div
                            class="rounded-xl border border-slate-200 bg-white p-4 md:p-5 shadow-sm mb-4"
                            wire:key="hrms-module-existing-view-{{ $moduleKey }}-e{{ (int) $moduleEpoch }}"
                        >
                            <h3 class="text-base font-semibold text-slate-900 mb-3">{{ __('View Records') }}</h3>
                            <x-hrms.module-create-only-existing-records
                                :show="true"
                                :employee="$employee"
                                :type="$existingViewType"
                                :wire-key="'module-existing-view-'.$moduleKey.'-e'.((int) $moduleEpoch)"
                            />
                        </div>
                    @endif

                    @if($showAddForm)
                        <div class="hrms-ref-form-user-mgmt-layout rounded-xl border border-slate-200 bg-white p-4 md:p-5 shadow-sm">
                            @if($showSectionHeadings)
                                <h3 class="text-base font-semibold text-slate-900 mb-3">
                                    {{ ($moduleKey ?? null) === 'promotion'
                                        ? __('Promote employee')
                                        : (($moduleKey ?? null) === 'time_scale' ? __('Grant Time Scale') : __('Add new Record')) }}
                                </h3>
                            @endif
                            @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                                'moduleKey' => $moduleKey,
                                'moduleEpoch' => $moduleEpoch,
                            ])
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.employees.partials.employee-module-form-scripts')
    @include('partials.record-detail-styles')
    @include('partials.ad-accordion-styles')
</div>
