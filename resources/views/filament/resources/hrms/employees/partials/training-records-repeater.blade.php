@php
    $hasRows = count($this->trainingRecordRows) > 0;
    $statusOptions = [
        'completed' => __('Completed'),
        'in_progress' => __('In progress'),
        'planned' => __('Planned'),
        'cancelled' => __('Cancelled'),
    ];
@endphp

<div class="hrms-training-records-field w-full">
    @if($hasRows)
        <div class="space-y-4">
            @foreach($this->trainingRecordRows as $key => $row)
                <div wire:key="training-record-{{ $key }}" class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        <div class="md:col-span-2">
                            <label class="ti-form-label text-xs mb-1">{{ __('Training title') }} <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                wire:model.blur="trainingRecordRows.{{ $key }}.title"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('e.g. Leadership workshop') }}"
                            />
                            @error('trainingRecordRows.'.$key.'.title')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Provider') }}</label>
                            <input
                                type="text"
                                wire:model.blur="trainingRecordRows.{{ $key }}.provider"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('Institute / trainer') }}"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Type') }}</label>
                            <input
                                type="text"
                                wire:model.blur="trainingRecordRows.{{ $key }}.trainingType"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('e.g. Workshop') }}"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Start date') }}</label>
                            <input type="date" wire:model.blur="trainingRecordRows.{{ $key }}.startDate" class="form-control w-full text-sm" />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('End date') }}</label>
                            <input type="date" wire:model.blur="trainingRecordRows.{{ $key }}.endDate" class="form-control w-full text-sm" />
                            @error('trainingRecordRows.'.$key.'.endDate')
                                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Duration') }}</label>
                            <input
                                type="text"
                                wire:model.blur="trainingRecordRows.{{ $key }}.duration"
                                class="form-control w-full text-sm"
                                placeholder="{{ __('e.g. 3 days') }}"
                            />
                        </div>
                        <div>
                            <label class="ti-form-label text-xs mb-1">{{ __('Status') }}</label>
                            <select wire:model.live="trainingRecordRows.{{ $key }}.status" class="form-control w-full text-sm">
                                @foreach($statusOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-2 xl:col-span-3">
                            <label class="ti-form-label text-xs mb-1">{{ __('Notes') }}</label>
                            <textarea wire:model.blur="trainingRecordRows.{{ $key }}.notes" rows="2" class="form-control w-full text-sm" placeholder="{{ __('Optional remarks') }}"></textarea>
                        </div>
                        <div class="md:col-span-2">
                            @php
                                $existingCertPath = $row['existingCertificatePath'] ?? null;
                                $existingCertName = $row['existingCertificateName'] ?? ($existingCertPath ? basename($existingCertPath) : null);
                            @endphp
                            @if(filled($existingCertPath) && filled($existingCertName))
                                <div class="mb-2 flex items-center gap-2 text-xs flex-wrap">
                                    <div class="flex items-center gap-1 text-muted">
                                        <i class="ri-file-text-line text-info"></i>
                                        <span class="font-medium">{{ __('Current:') }}</span>
                                    </div>
                                    <span
                                        class="text-defaulttextcolor dark:text-white font-medium truncate"
                                        style="max-width: 180px;"
                                        title="{{ $existingCertName }}"
                                    >{{ $existingCertName }}</span>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 px-2 py-1 rounded text-xs font-medium bg-primary/10 text-primary hover:bg-primary/20 border border-primary/20"
                                        title="{{ __('View file') }}"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js($existingCertName), @js($existingCertPath))"
                                    >
                                        <i class="ri-eye-line text-sm"></i>
                                        <span>{{ __('View') }}</span>
                                    </button>
                                </div>
                            @endif
                            <x-reusable-file-upload
                                wireModel="trainingCertificateFiles.{{ $key }}"
                                :label="filled($existingCertPath) ? __('Replace certificate') : __('Certificate')"
                                :compact="true"
                                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                maxSize="5MB"
                                errorKey="trainingCertificateFiles.{{ $key }}"
                                colSpan=""
                            />
                        </div>
                    </div>
                    <div class="flex justify-end mt-3 pt-3 border-t border-slate-100">
                        <button
                            type="button"
                            wire:click="removeTrainingRecord('{{ $key }}')"
                            class="ti-btn ti-btn-sm ti-btn-soft-danger"
                        >
                            <i class="ri-delete-bin-line me-1"></i>{{ __('Remove') }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No training records added yet.') }}</p>
        </div>
    @endif

    <button
        type="button"
        wire:click="addTrainingRecord"
        wire:loading.attr="disabled"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
    </button>
</div>
