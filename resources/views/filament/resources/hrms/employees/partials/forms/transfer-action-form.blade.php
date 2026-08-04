
                <div class="grid grid-cols-1 xl:grid-cols-2 gap-3 mb-4">
                    @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'from',
                        'title' => __('From placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ])
                    @include('filament.resources.hrms.employees.partials.transfer-placement-fields', [
                        'side' => 'to',
                        'title' => __('To placement'),
                        'officeScopeOptions' => $officeScopeOptions,
                        'designationOptions' => $designations,
                    ])
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order number') }}</label>
                        <input type="text" wire:model.blur="transferForm.orderNumber" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Order date') }}</label>
                        <input type="date" wire:model.live="transferForm.orderDate" class="form-control w-full text-sm" />
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Effective date') }} <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="transferForm.effectiveDate" class="form-control w-full text-sm" />
                        @error('transferForm.effectiveDate')<span class="text-danger text-xs">{{ $message }}</span>@enderror
                        @error('transferForm.toOrgWingId')<span class="text-danger text-xs block">{{ $message }}</span>@enderror
                    </div>
                    <div>
                        <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                        <select wire:model.live="transferForm.status" class="form-control w-full text-sm">
                            <option value="pending">{{ __('Pending') }}</option>
                            <option value="approved">{{ __('Approved') }}</option>
                            <option value="completed">{{ __('Completed') }}</option>
                            <option value="cancelled">{{ __('Cancelled') }}</option>
                        </select>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Reason') }}</label>
                        <textarea wire:model.blur="transferForm.reason" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                    <div class="xl:col-span-2">
                        <label class="ti-form-label text-xs mb-1">{{ __('Remarks') }}</label>
                        <textarea wire:model.blur="transferForm.remarks" rows="2" class="form-control w-full text-sm"></textarea>
                    </div>
                </div>
