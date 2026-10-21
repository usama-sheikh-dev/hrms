{{-- Budget settings create/edit form — category fixed by page (Medical / House) --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $listUrl = $listUrl ?? '#';
    $boxTitle = $boxTitle ?? __('Set Budget');
    $submitLabel = $submitLabel ?? __('Save');
    $showStatusField = (bool) ($showStatusField ?? false);
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ $boxTitle }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-reusable-text-field
                wireModel="form.amount"
                label="Amount"
                :required="true"
                errorKey="form.amount"
                type="number"
                step="0.01"
                :min="0"
                placeholder="0.00"
                :colSpan="$twoCol"
            />

            <x-reusable-date-picker
                wireModel="form.dateFrom"
                label="Start date"
                :required="true"
                errorKey="form.dateFrom"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :wireLive="false"
                :colSpan="$twoCol"
            />

            <x-reusable-date-picker
                wireModel="form.dateTo"
                label="End date"
                :required="true"
                errorKey="form.dateTo"
                placeholder="dd-mm-yyyy"
                maxDate=""
                minDate=""
                :wireLive="false"
                :colSpan="$twoCol"
            />

            @if ($showStatusField)
                <x-hrms.form-select-field
                    wireModel="form.status"
                    label="Status"
                    :required="true"
                    errorKey="form.status"
                    placeholder="Select Status"
                    :colSpan="$twoCol"
                    :options="[
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                    ]"
                    :initialValue="null"
                />
            @endif
        </div>
    </div>

    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
        show-when="getMissingFieldLabels().length > 0"
        labels-expr="getMissingFieldLabels().join(', ')"
    >
        <a href="{{ $listUrl }}"
           class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
            <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button
            type="submit"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            wire:loading.attr="disabled"
            wire:target="saveBudget"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="saveBudget" class="inline-flex items-center">
                <i class="ri-save-line me-1"></i>{{ $submitLabel }}
            </span>
            <span wire:loading wire:target="saveBudget" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>Saving...
            </span>
        </button>
    </x-form-action-row>
</div>
