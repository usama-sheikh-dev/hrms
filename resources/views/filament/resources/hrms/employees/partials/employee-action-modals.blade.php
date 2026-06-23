@php
    $regionalOffices = $this->regionalOfficeOptionsForActionModals();
    $designations = $this->designationOptionsForActionModals();
    $externalDepts = $this->externalDeptOptionsForActionModals();
    $disciplinaryTypes = [
        'warning' => __('Warning'),
        'show_cause' => __('Show cause'),
        'suspension' => __('Suspension'),
        'penalty' => __('Penalty'),
        'dismissal' => __('Dismissal'),
    ];
    $severityOptions = [
        'low' => __('Low'),
        'medium' => __('Medium'),
        'high' => __('High'),
    ];
    $modal = $this->activeEmployeeActionModal;
    $moreActions = [
        [
            'key' => 'disciplinary',
            'title' => __('Disciplinary action'),
            'description' => __('Record warnings, suspensions, or penalties.'),
            'icon' => 'ri-error-warning-line',
            'iconClass' => 'text-amber-600 bg-amber-50',
        ],
        [
            'key' => 'inter_transfer',
            'title' => __('Inter-transfer action'),
            'description' => __('Transfer between regional offices or designations.'),
            'icon' => 'ri-arrow-left-right-line',
            'iconClass' => 'text-blue-600 bg-blue-50',
        ],
        [
            'key' => 'deputation',
            'title' => __('Deputation action'),
            'description' => __('Record deputation periods and extensions.'),
            'icon' => 'ri-exchange-line',
            'iconClass' => 'text-violet-600 bg-violet-50',
        ],
    ];
@endphp

@if(filled($modal))
    <div class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4" wire:keydown.escape.window="$wire.closeEmployeeActionModal()">
        <div class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl" @click.stop>
            @if($modal === 'picker')
                <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('More actions') }}</h3>
                <p class="text-sm text-slate-600 mb-5">{{ $this->actionEmployeeLabel }}</p>
                <p class="text-sm text-slate-500 mb-4">{{ __('Choose an action to continue. You will be asked to fill in the required details next.') }}</p>
                <div class="grid grid-cols-1 gap-3 mb-5">
                    @foreach($moreActions as $action)
                        <button
                            type="button"
                            wire:click="selectEmployeeMoreAction('{{ $action['key'] }}')"
                            wire:loading.attr="disabled"
                            class="flex items-start gap-4 w-full text-start rounded-xl border border-slate-200 bg-white p-4 shadow-sm hover:border-primary/40 hover:bg-primary/5 transition-colors"
                        >
                            <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg {{ $action['iconClass'] }}">
                                <i class="{{ $action['icon'] }} text-xl"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-semibold text-slate-900">{{ $action['title'] }}</span>
                                <span class="block text-xs text-slate-500 mt-1">{{ $action['description'] }}</span>
                            </span>
                            <i class="ri-arrow-right-s-line text-slate-400 text-lg shrink-0 mt-1"></i>
                        </button>
                    @endforeach
                </div>
                <div class="flex justify-end">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                </div>
            @elseif($modal === 'disciplinary')
                <div class="flex items-center gap-2 mb-4">
                    <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                        <i class="ri-arrow-left-line"></i>
                    </button>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Disciplinary action') }}</h3>
                        <p class="text-sm text-slate-600 mb-0">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Action type') }}</label>
                        <select wire:model.live="disciplinaryForm.actionType" class="form-control w-full text-sm">
                            @foreach($disciplinaryTypes as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('disciplinaryForm.actionType')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Severity') }}</label>
                        <select wire:model.live="disciplinaryForm.severity" class="form-control w-full text-sm">
                            @foreach($severityOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Incident date') }}</label>
                        <input type="date" wire:model.live="disciplinaryForm.incidentDate" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Action date') }}</label>
                        <input type="date" wire:model.live="disciplinaryForm.actionDate" class="form-control w-full text-sm" />
                        @error('disciplinaryForm.actionDate')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order reference') }}</label>
                        <input type="text" wire:model.blur="disciplinaryForm.orderReference" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                        <select wire:model.live="disciplinaryForm.status" class="form-control w-full text-sm">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="closed">{{ __('Closed') }}</option>
                            <option value="appealed">{{ __('Appealed') }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Description') }}</label>
                        <textarea wire:model.blur="disciplinaryForm.description" rows="3" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
                        <textarea wire:model.blur="disciplinaryForm.remarks" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <x-reusable-file-upload
                            wireModel="disciplinaryDocumentFile"
                            :label="__('Supporting document')"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            maxSize="5MB"
                            errorKey="disciplinaryDocumentFile"
                            colSpan=""
                        />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDisciplinaryAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @elseif($modal === 'inter_transfer')
                <div class="flex items-center gap-2 mb-4">
                    <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                        <i class="ri-arrow-left-line"></i>
                    </button>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Inter-transfer action') }}</h3>
                        <p class="text-sm text-slate-600 mb-0">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('From regional office') }}</label>
                        <select wire:model.live="interTransferForm.fromRegionalOfficeId" class="form-control w-full text-sm">
                            <option value="">{{ __('Select office') }}</option>
                            @foreach($regionalOffices as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('To regional office') }} <span class="text-danger">*</span></label>
                        <select wire:model.live="interTransferForm.toRegionalOfficeId" class="form-control w-full text-sm">
                            <option value="">{{ __('Select office') }}</option>
                            @foreach($regionalOffices as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                            @endforeach
                        </select>
                        @error('interTransferForm.toRegionalOfficeId')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('From designation') }}</label>
                        <select wire:model.live="interTransferForm.fromDesignationId" class="form-control w-full text-sm">
                            <option value="">{{ __('Select designation') }}</option>
                            @foreach($designations as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('To designation') }}</label>
                        <select wire:model.live="interTransferForm.toDesignationId" class="form-control w-full text-sm">
                            <option value="">{{ __('Select designation') }}</option>
                            @foreach($designations as $opt)
                                <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order number') }}</label>
                        <input type="text" wire:model.blur="interTransferForm.orderNumber" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order date') }}</label>
                        <input type="date" wire:model.live="interTransferForm.orderDate" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Effective date') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="interTransferForm.effectiveDate" class="form-control w-full text-sm" />
                        @error('interTransferForm.effectiveDate')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                        <select wire:model.live="interTransferForm.status" class="form-control w-full text-sm">
                            <option value="pending">{{ __('Pending') }}</option>
                            <option value="approved">{{ __('Approved') }}</option>
                            <option value="completed">{{ __('Completed') }}</option>
                            <option value="cancelled">{{ __('Cancelled') }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Reason') }}</label>
                        <textarea wire:model.blur="interTransferForm.reason" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
                        <textarea wire:model.blur="interTransferForm.remarks" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveInterTransferAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @elseif($modal === 'deputation')
                <div class="flex items-center gap-2 mb-4">
                    <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
                        <i class="ri-arrow-left-line"></i>
                    </button>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Deputation action') }}</h3>
                        <p class="text-sm text-slate-600 mb-0">{{ $this->actionEmployeeLabel }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Direction') }}</label>
                        <select wire:model.live="deputationForm.direction" class="form-control w-full text-sm">
                            <option value="outgoing">{{ __('Outgoing') }}</option>
                            <option value="incoming">{{ __('Incoming') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                        <select wire:model.live="deputationForm.status" class="form-control w-full text-sm">
                            <option value="active">{{ __('Active') }}</option>
                            <option value="extended">{{ __('Extended') }}</option>
                            <option value="completed">{{ __('Completed') }}</option>
                            <option value="cancelled">{{ __('Cancelled') }}</option>
                        </select>
                    </div>
                    @if(count($externalDepts) > 0)
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Parent organization') }}</label>
                            <select wire:model.live="deputationForm.parentOrgId" class="form-control w-full text-sm">
                                <option value="">{{ __('Select') }}</option>
                                @foreach($externalDepts as $opt)
                                    <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Borrowing organization') }}</label>
                            <select wire:model.live="deputationForm.borrowingOrgId" class="form-control w-full text-sm">
                                <option value="">{{ __('Select') }}</option>
                                @foreach($externalDepts as $opt)
                                    <option value="{{ $opt['id'] }}">{{ $opt['name'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="md:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Position at departure') }}</label>
                        <input type="text" wire:model.blur="deputationForm.positionAtDeparture" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Initial period from') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="deputationForm.initialPeriodFrom" class="form-control w-full text-sm" />
                        @error('deputationForm.initialPeriodFrom')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Initial period to') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="deputationForm.initialPeriodTo" class="form-control w-full text-sm" />
                        @error('deputationForm.initialPeriodTo')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Extended period from') }}</label>
                        <input type="date" wire:model.live="deputationForm.extendedPeriodFrom" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Extended period to') }}</label>
                        <input type="date" wire:model.live="deputationForm.extendedPeriodTo" class="form-control w-full text-sm" />
                        @error('deputationForm.extendedPeriodTo')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
                    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDeputationAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
                </div>
            @endif
        </div>
    </div>
@endif
