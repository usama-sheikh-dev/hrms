@props([
    'options' => [], // Array of items to display
    'optgroups' => [], // Grouped options: [{ label, options: [...] }]
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'subDisplayField' => null, // Optional secondary field to display (e.g., organization)
    'disabledField' => 'disabled', // Option key marking a row as non-selectable
    'badgeField' => 'badge', // Option key for trailing badge label (e.g. Completed)
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name') - leave empty for deferred mode
    'placeholder' => 'Select Option',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name') - defaults to wireModel
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'disabled' => false, // Whether the dropdown is disabled
    'deferred' => false, // If true, don't trigger Livewire until form submit
    'name' => null, // Name attribute for deferred mode (for form submission)
    'value' => null, // Initial value for deferred mode
    'validationType' => null, // Validation type: 'status', 'type', etc. (for deferred mode)
    'validationFunction' => null, // Custom validation function name (for deferred mode)
    'reactive' => false, // If true, uses wire:model.live on hidden input (dependent dropdowns)
    'alpineModel' => null, // Alpine x-model for non-Livewire forms
    'alpineName' => null, // Alpine x-bind:name (e.g. `classrooms[${index}][floor]`)
    'infoText' => null, // Optional help text for field-info-icon (registration_sys parity)
    'optgroupHeaderClass' => 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-textmuted dark:text-white/60 bg-gray-50 dark:bg-gray-800/50 border-b border-defaultborder dark:border-defaultborder/10',
])

@php
    // Create a stable component ID based on wireModel or name to prevent re-rendering issues
    $identifier = $wireModel ?: ($name ?: 'unlabeled');
    $componentId = 'dropdown-' . md5($identifier . '-' . ($label ?: 'unlabeled'));
    $resolvedErrorKey = $errorKey ?? $wireModel;
    $hasError = filled($resolvedErrorKey) && $errors->has($resolvedErrorKey);
    $fieldName = $name ?? ($wireModel ? str_replace(['data.', '.'], ['', '_'], $wireModel) : '');
    $fieldId = 'deferred_dropdown_' . md5($identifier . $label);
    $resolvedHiddenName = $name;
    if ($resolvedHiddenName === null && filled($wireModel)) {
        $resolvedHiddenName = str_starts_with((string) $wireModel, 'data.')
            ? str_replace('data.', '', (string) $wireModel)
            : (string) $wireModel;
    }
@endphp

@if($colSpan)
<div class="{{ $colSpan }}">
@endif
<div
    class="relative w-full"
    data-dropdown-options="{{ e(json_encode($options, JSON_UNESCAPED_UNICODE)) }}"
    data-dropdown-optgroups="{{ e(json_encode($optgroups, JSON_UNESCAPED_UNICODE)) }}"
    @if($deferred) wire:ignore @endif
    style="z-index: auto;"
    x-data="window.reusableDropdown({
        componentId: @js($componentId),
        wireModel: @js($deferred ? '' : $wireModel),
        selectedValue: @js($value),
        options: @js($options),
        optgroups: @js($optgroups ?? []),
        valueField: @js($valueField),
        displayField: @js($displayField),
        subDisplayField: @js($subDisplayField),
        disabledField: @js($disabledField),
        badgeField: @js($badgeField),
        initialDisabled: @js($disabled),
        deferred: @js($deferred),
        reactive: @js($reactive),
        required: @js($required),
        fieldName: @js($fieldName),
        fieldId: @js($fieldId),
        validationType: @js($validationType),
        validationFunction: @js($validationFunction)
    })" 
    x-init="init()">
    @if($label)
        <label class="ti-form-label">
            {{ $label }}
            @if($infoText)
                <x-field-info-icon :text="$infoText" />
            @endif
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    
    <button 
        type="button"
        :id="fieldId"
        @click.stop="toggleDropdown()"
        :disabled="showLoader || isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null"
        class="w-full form-control text-left flex items-center gap-2 justify-between overflow-x-hidden min-h-[2.875rem] rounded-md bg-white border border-solid border-inputborder dark:border-white/10 dark:bg-bodybg shadow-none transition-[border-color,box-shadow] duration-150"
            @if($hasError) aria-invalid="true" @endif
            @class(['!border-danger !ring-2 !ring-red-500' => $hasError])
            :class="{ 
                '!border-primary !ring-2 !ring-primary/20': isOpen && !$el.classList.contains('border-danger'), 
                'opacity-70 cursor-not-allowed': showLoader || isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null,
                '!border-danger !ring-2 !ring-red-500': deferred && hasError
            }"
    >
        <span class="inline-flex items-center gap-2 min-w-0 flex-1 text-start text-textmuted" x-show="showLoader">
            <i class="ri-loader-2-fill animate-spin text-[1rem] shrink-0" aria-hidden="true"></i>
            <span class="truncate">{{ __('Loading...') }}</span>
        </span>
        <span class="min-w-0 flex-1 truncate text-start leading-snug text-defaulttextcolor dark:text-white" x-show="!showLoader" x-cloak x-text="selectedTitle || @js($placeholder)"></span>
        <svg x-show="!showLoader" x-cloak class="w-4 h-4 transition-transform text-textmuted" :class="{ 'rotate-180': isOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    
        @if(filled($resolvedErrorKey))
            @error($resolvedErrorKey)
                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
            @enderror
        @endif
    
    <div 
        :id="'dropdownMenu-' + componentId"
        class="absolute w-full bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded shadow-lg"
        :class="{
            'mt-2 mb-0': !showAbove,
            'mb-2 mt-0': showAbove
        }"
        :style="menuPanelStyle"
        x-show="isOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
    >
        <input 
            type="text" 
            :id="'searchInput-' + componentId"
            :placeholder="@js($searchPlaceholder)"
            class="w-full px-3 py-2 border-b border-defaultborder dark:border-defaultborder/10 focus:outline-none form-control bg-transparent"
            x-model="searchQuery"
            @input="filterOptions()"
            @keydown.escape="closeDropdown()"
        >
        <ul class="reusable-dropdown-options-list {{ $maxHeight }} overflow-y-auto overflow-x-hidden">
            <template x-for="(option, index) in filteredOptions" :key="index">
                <li
                    class="px-3 py-2 transition-colors flex items-center justify-between gap-2"
                    :class="optionIsDisabled(option)
                        ? 'opacity-60 cursor-not-allowed'
                        : 'hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer'"
                    :data-value="option[valueField]"
                    @click="!optionIsDisabled(option) && selectOption(option)"
                >
                    <div class="min-w-0 flex-1">
                        <div class="text-defaulttextcolor dark:text-white" x-text="option[displayField]"></div>
                        <template x-if="subDisplayField && option[subDisplayField]">
                            <div class="text-xs text-textmuted dark:text-white/50" x-text="option[subDisplayField]"></div>
                        </template>
                    </div>
                    <template x-if="optionBadge(option)">
                        <span class="badge bg-success/10 text-success text-xs font-medium shrink-0" x-text="optionBadge(option)"></span>
                    </template>
                </li>
            </template>
            <template x-for="(group, groupIndex) in filteredOptgroups" :key="'group-' + groupIndex">
                <li>
                    <div class="{{ $optgroupHeaderClass }}">
                        <span x-text="group.label"></span>
                    </div>
                    <template x-if="!group.options || group.options.length === 0">
                        <div class="px-6 py-2 text-sm text-textmuted dark:text-white/50 italic">No record found.</div>
                    </template>
                    <template x-for="(option, index) in group.options" :key="'group-' + groupIndex + '-opt-' + index">
                        <li
                            class="px-6 py-2 transition-colors flex items-center justify-between gap-2"
                            :class="optionIsDisabled(option)
                                ? 'opacity-60 cursor-not-allowed'
                                : 'hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer'"
                            :data-value="option[valueField]"
                            @click="!optionIsDisabled(option) && selectOption(option)"
                        >
                            <div class="min-w-0 flex-1">
                                <div class="text-defaulttextcolor dark:text-white" x-text="option[displayField]"></div>
                                <template x-if="subDisplayField && option[subDisplayField]">
                                    <div class="text-xs text-textmuted dark:text-white/50" x-text="option[subDisplayField]"></div>
                                </template>
                            </div>
                            <template x-if="optionBadge(option)">
                                <span class="badge bg-success/10 text-success text-xs font-medium shrink-0" x-text="optionBadge(option)"></span>
                            </template>
                        </li>
                    </template>
                </li>
            </template>
            <template x-if="!hasFilteredResults()">
                <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center" x-text="typeof emptyOptionsLabel === 'function' ? emptyOptionsLabel() : 'No options found'"></li>
            </template>
        </ul>
    </div>
    
    {{-- Hidden input: Livewire (defer/live), deferred Alpine forms, or Alpine-only --}}
    @if($wireModel && !$deferred)
        @if($reactive)
            <input type="hidden" wire:model.live="{{ $wireModel }}" @if(filled($resolvedHiddenName)) name="{{ $resolvedHiddenName }}" @endif x-ref="hiddenInput">
        @else
            <input type="hidden" wire:model.defer="{{ $wireModel }}" @if(filled($resolvedHiddenName)) name="{{ $resolvedHiddenName }}" @endif x-ref="hiddenInput">
        @endif
    @elseif($deferred)
        <input type="hidden" name="{{ $fieldName }}" id="{{ $fieldId }}_hidden" :value="selectedValue" x-model="selectedValue" x-ref="hiddenInput">
    @else
        <input
            type="hidden"
            x-ref="hiddenInput"
            @if(!empty($alpineModel)) x-model="{{ $alpineModel }}" @endif
            @if(!empty($alpineName))
                x-bind:name="{{ $alpineName }}"
            @elseif(filled($resolvedHiddenName))
                name="{{ $resolvedHiddenName }}"
            @endif
            :value="selectedValue"
        >
    @endif
    </div>
    
@if($colSpan)
</div>
@endif

<style>
[x-cloak] { display: none !important; }

.reusable-dropdown-options-list {
    scrollbar-width: auto;
    scrollbar-color: #94a3b8 #e2e8f0;
}
.reusable-dropdown-options-list::-webkit-scrollbar {
    width: 8px;
}
.reusable-dropdown-options-list::-webkit-scrollbar-button {
    display: none;
    height: 0;
    width: 0;
}
.reusable-dropdown-options-list::-webkit-scrollbar-track {
    background: #e2e8f0;
    border-radius: 4px;
}
.reusable-dropdown-options-list::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 4px;
}
.reusable-dropdown-options-list::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}
.dark .reusable-dropdown-options-list {
    scrollbar-color: #475569 #334155;
}
.dark .reusable-dropdown-options-list::-webkit-scrollbar-track {
    background: #334155;
}
.dark .reusable-dropdown-options-list::-webkit-scrollbar-thumb {
    background: #475569;
}
.dark .reusable-dropdown-options-list::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}
</style>

@if($deferred)
<script>
    // Store dropdown info for form submission
    if (typeof window.deferredDropdownFields === 'undefined') {
        window.deferredDropdownFields = {};
    }
    window.deferredDropdownFields['{{ $fieldId }}'] = {
        name: '{{ $fieldName }}',
        required: {{ $required ? 'true' : 'false' }},
        validationType: '{{ $validationType }}',
        validationFunction: '{{ $validationFunction }}'
    };
</script>
@endif