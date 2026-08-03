{{-- Admin Settings: Medical + House FY budgets --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :dashboard-href="$dashboardUrl"
                class="mb-4 pt-1"
            />

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="mb-4">
                <h2 class="text-lg font-semibold text-slate-900 mb-0">{{ $boxTitle }}</h2>
            </div>

            <div class="grid grid-cols-12 gap-6">
                {{-- Medical Reimbursement budget --}}
                <div class="col-span-12 xl:col-span-6">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header border-b border-slate-100">
                            <div class="box-title flex items-center gap-2 mb-0">
                                <i class="ri-heart-pulse-line text-danger"></i>
                                {{ __('Medical Reimbursement') }}
                            </div>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <div class="mb-4">
                                <label class="ti-form-label mb-2 block">{{ __('Total Budget') }}</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    wire:model="medicalForm.totalBudget"
                                    class="form-control w-full @error('medicalForm.totalBudget') border-danger @enderror"
                                    @disabled(! $canUpdate)
                                />
                                @error('medicalForm.totalBudget')
                                    <span class="text-danger text-sm mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            @if($canUpdate)
                                <div class="flex justify-end">
                                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveMedicalBudget" wire:loading.attr="disabled">
                                        {{ __('Save Medical Budget') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- House Requisition budget --}}
                <div class="col-span-12 xl:col-span-6">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header border-b border-slate-100">
                            <div class="box-title flex items-center gap-2 mb-0">
                                <i class="ri-home-4-line text-primary"></i>
                                {{ __('House Requisition') }}
                            </div>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <div class="mb-4">
                                <label class="ti-form-label mb-2 block">{{ __('Total Budget') }}</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    wire:model="houseForm.totalBudget"
                                    class="form-control w-full @error('houseForm.totalBudget') border-danger @enderror"
                                    @disabled(! $canUpdate)
                                />
                                @error('houseForm.totalBudget')
                                    <span class="text-danger text-sm mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>
                            @if($canUpdate)
                                <div class="flex justify-end">
                                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveHouseBudget" wire:loading.attr="disabled">
                                        {{ __('Save House Budget') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
