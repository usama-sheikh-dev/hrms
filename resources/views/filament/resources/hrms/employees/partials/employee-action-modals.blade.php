@php
    use App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource;
    use App\Models\HrmsEmployee;
    use App\Support\HrmsEmployeeModuleCatalog;
    use App\Support\HrmsOfficeScope;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $modal = $this->activeEmployeeActionModal;
    $isPickerModal = $modal === 'picker';
    $modulesInline = (bool) ($this->employeeModulesInline ?? false);

    // Skip heavy option queries for the More picker (cards only) and when Edit uses inline modules.
    $officeScopeOptions = [];
    $designations = [];
    $postingScope = $this->postingForm['officeScope'] ?? HrmsOfficeScope::HEAD_OFFICE;
    $postingDesignations = [];
    $postingUsesProject = false;
    $postingProjectOptions = [];
    $postingAllowsOps = false;
    $postingOpsPayScaleLabel = '';
    $postingOpsDesignationOptions = [];

    $formModalsNeedingOptions = ['posting', 'deputation', 'extension', 'disciplinary', 'education_training', 'house_requisition', 'medical_reimbursement'];
    if (filled($modal) && ! $isPickerModal && in_array($modal, $formModalsNeedingOptions, true)) {
        $officeScopeOptions = $this->officeScopeOptionsForActionModals();
        $designations = $this->designationOptionsForActionModals();
        $postingDesignations = $modal === 'posting' ? $this->postingDesignationOptions() : [];
        $postingUsesProject = $modal === 'posting' && $this->postingUsesProjectPositions();
        $postingProjectOptions = $modal === 'posting' && $postingUsesProject ? $this->postingProjectOptions() : [];
        $postingAllowsOps = $modal === 'posting' && $this->postingAllowsOps();
        $postingOpsPayScaleLabel = $modal === 'posting' ? $this->postingOpsPayScaleLabel() : '';
        $postingOpsDesignationOptions = $modal === 'posting' ? $this->postingOpsDesignationOptions() : [];
    }

    $actionEmployee = filled($this->actionEmployeeId)
        ? HrmsEmployee::query()->with('employeeType')->find($this->actionEmployeeId)
        : null;
    $moreActions = HrmsEmployeeModuleCatalog::forEmployee($actionEmployee);
@endphp

@if(filled($modal))
    <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" data-employee-action-modal wire:keydown.escape.window="$wire.closeEmployeeActionModal()">
        <div @class([
            'hrms-employee-action-modal hrms-ref-form-user-mgmt-layout w-full max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl',
            'max-w-5xl' => in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case', 'hospital_registration'], true),
            'max-w-2xl' => ! in_array($modal, ['posting', 'picker', 'house_requisition', 'documents', 'education', 'service_records', 'death_case', 'hospital_registration'], true),
        ]) @click.stop>
            @if($modal === 'picker')
                <div class="flex items-start justify-between gap-3 mb-1">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('More actions') }}</h3>
                        <p class="text-sm text-slate-600 mb-0">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                <p class="text-sm text-slate-500 mb-4 mt-3">{{ __('Choose a module to update for this employee.') }}</p>
                @if(filled($this->employeeActionNotice))
                    <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                        {{ $this->employeeActionNotice }}
                    </div>
                @endif
                <div
                    class="relative grid grid-cols-1 sm:grid-cols-2 gap-3 mb-5"
                    wire:loading.class="opacity-60 pointer-events-none"
                    wire:target="openMoreActionsModal,selectEmployeeMoreAction"
                >
                    <div
                        class="absolute inset-0 z-10 hidden items-center justify-center rounded-xl bg-white/70"
                        wire:loading.flex
                        wire:target="openMoreActionsModal,selectEmployeeMoreAction"
                    >
                        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 shadow-sm">
                            <i class="ri-loader-4-line animate-spin text-base"></i>
                            {{ __('Loading…') }}
                        </span>
                    </div>
                    @foreach($moreActions as $action)
                        @continue(! ($action['available'] ?? true))
                        @php
                            $moduleUrl = ($actionEmployee && ! $modulesInline)
                                ? HrmsEmployeeResource::getUrl('module', [
                                    'record' => $actionEmployee,
                                    'module' => $action['key'],
                                ])
                                : null;
                        @endphp
                        @if($moduleUrl)
                            <a
                                href="{{ $moduleUrl }}"
                                wire:navigate
                                class="flex items-start gap-3 w-full text-start rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-colors hover:border-primary/40 hover:bg-primary/5"
                            >
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $action['iconClass'] }}">
                                    <i class="{{ $action['icon'] }} text-lg"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">
                                        {{ $action['title'] }}
                                    </span>
                                    @if(filled($action['description'] ?? null))
                                        <span class="block text-xs text-slate-500 mt-1">{{ $action['description'] }}</span>
                                    @endif
                                </span>
                                <i class="ri-arrow-right-s-line text-slate-400 text-lg shrink-0 mt-1"></i>
                            </a>
                        @else
                            <button
                                type="button"
                                wire:click="selectEmployeeMoreAction('{{ $action['key'] }}')"
                                wire:loading.attr="disabled"
                                class="flex items-start gap-3 w-full text-start rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition-colors hover:border-primary/40 hover:bg-primary/5"
                            >
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $action['iconClass'] }}">
                                    <i class="{{ $action['icon'] }} text-lg"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">
                                        {{ $action['title'] }}
                                    </span>
                                    @if(filled($action['description'] ?? null))
                                        <span class="block text-xs text-slate-500 mt-1">{{ $action['description'] }}</span>
                                    @endif
                                </span>
                                <i class="ri-arrow-right-s-line text-slate-400 text-lg shrink-0 mt-1"></i>
                            </button>
                        @endif
                    @endforeach
                </div>
                <div class="flex justify-end">
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                </div>
            @elseif($modal === 'posting')
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Posting/Transfer Details') }}</h3>
                        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                @include('filament.resources.hrms.employees.partials.forms.posting-action-form', [
                    'twoCol' => $twoCol,
                    'postingScope' => $postingScope,
                    'postingDesignations' => $postingDesignations,
                    'postingUsesProject' => $postingUsesProject,
                    'postingProjectOptions' => $postingProjectOptions,
                    'postingAllowsOps' => $postingAllowsOps,
                    'postingOpsPayScaleLabel' => $postingOpsPayScaleLabel,
                    'postingOpsDesignationOptions' => $postingOpsDesignationOptions,
                    'officeScopeOptions' => $officeScopeOptions,
                ])

                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                    <x-reusable-livewire-save-button
                        wireTarget="savePostingAction"
                        :text="__('Save record')"
                        :loadingText="__('Saving...')"
                        :showLoadingIcon="false"
                        icon="ri-save-line"
                    />
                </div>
            @elseif($modal === 'disciplinary')
                @php
                    $penaltyTypeOptions = \App\Support\HrmsDisciplinaryPenalties::typeOptions();
                    $penaltyOptions = \App\Support\HrmsDisciplinaryPenalties::penaltyOptions($this->disciplinaryForm['penaltyType'] ?? null);
                @endphp
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Disciplinary proceedings') }}</h3>
                        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-hrms.form-select-field
                        wireModel="disciplinaryForm.penaltyType"
                        :label="__('Type of Penalty')"
                        :required="true"
                        errorKey="disciplinaryForm.penaltyType"
                        :colSpan="$twoCol"
                        :options="$penaltyTypeOptions"
                    />
                    <div wire:key="disciplinary-penalty-{{ md5((string) ($this->disciplinaryForm['penaltyType'] ?? '')) }}" class="{{ $twoCol }}">
                        <x-hrms.form-select-field
                            wireModel="disciplinaryForm.penalty"
                            :label="__('Penalty')"
                            :required="true"
                            errorKey="disciplinaryForm.penalty"
                            colSpan="col-span-12"
                            :options="$penaltyOptions"
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('Date of Penalty') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            wire:model.live="disciplinaryForm.dateOfPenalty"
                            class="form-control w-full hrms-flatpickr-date-input @error('disciplinaryForm.dateOfPenalty') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                        @error('disciplinaryForm.dateOfPenalty')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                    <x-reusable-text-field
                        wireModel="disciplinaryForm.authority"
                        :label="__('Authority')"
                        errorKey="disciplinaryForm.authority"
                        :placeholder="__('Authority that imposed the penalty')"
                        :colSpan="$twoCol"
                    />
                    <x-hrms.form-textarea-field
                        wireModel="disciplinaryForm.remarks"
                        :label="__('Remarks')"
                        errorKey="disciplinaryForm.remarks"
                        :placeholder="__('Specification (if any)')"
                        :rows="3"
                        colSpan="col-span-12"
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                    <x-reusable-livewire-save-button
                        wireTarget="saveDisciplinaryAction"
                        :text="__('Save record')"
                        :loadingText="__('Saving...')"
                        icon="ri-save-line"
                    />
                </div>
            @elseif($modal === 'education')
                @include('filament.resources.hrms.employees.partials.education-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'education_training')
                @php
                    $trainingLocationOptions = \App\Models\HrmsEmployeeTraining::locationTypeOptions();
                @endphp
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Trainings') }}</h3>
                        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>

                <h4 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Add training') }}</h4>
                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
                    <x-reusable-text-field
                        wireModel="trainingForm.title"
                        :label="__('Title')"
                        :required="true"
                        errorKey="trainingForm.title"
                        :placeholder="__('Training title')"
                        :colSpan="$twoCol"
                    />
                    <x-hrms.form-select-field
                        wireModel="trainingForm.locationType"
                        :label="__('Local / Foreign')"
                        errorKey="trainingForm.locationType"
                        :colSpan="$twoCol"
                        :options="$trainingLocationOptions"
                    />
                    <x-reusable-text-field
                        wireModel="trainingForm.organizedBy"
                        :label="__('Organized by')"
                        errorKey="trainingForm.organizedBy"
                        :placeholder="__('Organizing body')"
                        :colSpan="$twoCol"
                    />
                    <x-reusable-text-field
                        wireModel="trainingForm.countryCity"
                        :label="__('Country / City Name')"
                        errorKey="trainingForm.countryCity"
                        :placeholder="__('Country or city')"
                        :colSpan="$twoCol"
                    />
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('From') }}</label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateFrom"
                            class="form-control w-full hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                    </div>
                    <div class="{{ $twoCol }}">
                        <label class="ti-form-label mb-2 block">{{ __('To') }}</label>
                        <input
                            type="text"
                            wire:model.live="trainingForm.dateTo"
                            class="form-control w-full hrms-flatpickr-date-input @error('trainingForm.dateTo') border-danger @enderror"
                            placeholder="dd-mm-yyyy"
                            autocomplete="off"
                            readonly
                        />
                        @error('trainingForm.dateTo')
                            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                    <x-reusable-livewire-save-button
                        wireTarget="saveTrainingAction"
                        :text="__('Save record')"
                        :loadingText="__('Saving...')"
                        icon="ri-save-line"
                    />
                </div>
            @elseif($modal === 'house_requisition')
                @include('filament.resources.hrms.employees.partials.house-requisition-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'medical_reimbursement')
                @include('filament.resources.hrms.employees.partials.medical-reimbursement-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'extension')
                @include('filament.resources.hrms.employees.partials.extension-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'documents')
                @include('filament.resources.hrms.employees.partials.documents-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'service_records')
                @include('filament.resources.hrms.employees.partials.service-records-action-modal')
            @elseif($modal === 'death_case')
                @include('filament.resources.hrms.employees.partials.death-case-action-modal', ['twoCol' => $twoCol])
            @elseif($modal === 'hospital_registration')
                @include('filament.resources.hrms.employees.partials.hospital-registration-action-modal')
            @elseif($modal === 'deputation')
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Deputation Out action') }}</h3>
                        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                        wire:click="closeEmployeeActionModal"
                        title="{{ __('Close') }}"
                        aria-label="{{ __('Close') }}"
                    >
                        <i class="ri-close-line text-xl"></i>
                    </button>
                </div>
                @include('filament.resources.hrms.employees.partials.forms.deputation-action-form', ['twoCol' => $twoCol])
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
                    <x-reusable-livewire-save-button
                        wireTarget="saveDeputationAction"
                        :text="__('Save record')"
                        :loadingText="__('Saving...')"
                        icon="ri-save-line"
                    />
                </div>
            @endif
        </div>
    </div>
@endif
