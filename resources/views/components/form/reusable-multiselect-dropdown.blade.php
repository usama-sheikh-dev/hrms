@props([
    'options' => [], // Array of items to display
    'optgroups' => [], // Array of optgroups with label and options
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'placeholder' => 'Select Options',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helperText' => 'Hold Ctrl/Cmd to select multiple options.',
    'name' => null, // HTML name for Alpine / plain form posts (registration_sys parity)
    'defer' => false, // true: defer Livewire sync until submit-style flows; false: immediate $wire.set when applicable
    'infoText' => null,
    'selectedValues' => [],
])

@php
    $componentKey = $wireModel ?: ($name ?? ($label ?: 'unlabeled'));
    $componentId = 'multiselect-' . md5($componentKey);
    $resolvedErrorKey = $errorKey ?? $wireModel;
    $hasServerError = filled($resolvedErrorKey) && $errors->has($resolvedErrorKey);
@endphp

<div @if($colSpan) class="{{ $colSpan }}" @endif>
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
    
    <div class="relative" x-data="window.reusableMultiselect({
        componentId: @js($componentId),
        wireModel: @js($wireModel),
        selectedValues: @js(array_values(array_map('strval', $selectedValues))),
        options: @js($options),
        optgroups: @js($optgroups ?? []),
        valueField: @js($valueField),
        displayField: @js($displayField),
        placeholder: @js($placeholder),
        defer: @js($defer)
    })" x-init="init()">
        
        <div 
            class="w-full form-control flex items-center gap-2 justify-between overflow-hidden min-h-[2.875rem] rounded-md bg-white border border-solid border-inputborder dark:border-white/10 dark:bg-bodybg shadow-none transition-[border-color,box-shadow] duration-150"
            @class(['!border-danger !ring-2 !ring-red-500' => $hasServerError])
            :class="{ '!border-primary !ring-2 !ring-primary/20': isOpen && ! @js($hasServerError) }"
            @click.stop="toggleDropdown()"
        >
            <div class="flex-1 flex flex-wrap items-center gap-1 min-h-[24px]">
                <template x-if="selectedValues.length === 0">
                    <span class="text-textmuted px-2 py-0.5 text-sm" x-text="placeholder"></span>
                </template>
                <template x-if="selectedValues.length > 0">
                    <template x-for="(value, index) in selectedValues" :key="index">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-primary/10 dark:bg-primary/20 text-primary dark:text-primary rounded text-sm">
                            <span x-text="getOptionName(value)"></span>
                            <button 
                                type="button"
                                @click.stop="removeOption(value)"
                                class="hover:bg-primary/20 rounded-full p-0.5 transition-colors"
                                title="Remove"
                            >
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </span>
                    </template>
                </template>
            </div>
            <button 
                type="button"
                class="flex-shrink-0 p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition-colors"
            >
                <svg class="w-4 h-4 transition-transform text-textmuted" :class="{ 'rotate-180': isOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
        </div>

        <!-- Dropdown Menu -->
        <div 
            x-show="isOpen"
            x-cloak
            @click.away="closeDropdown()"
            :style="'display: ' + (isOpen ? 'block' : 'none') + '; position: absolute !important; z-index: 9999 !important; top: 100%; left: 0; right: 0; margin-top: 0.25rem;'"
            class="bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded-md shadow-lg"
        >
            <!-- Search Input -->
            <div class="p-2 border-b border-defaultborder dark:border-defaultborder/10">
                <input 
                    type="text" 
                    :id="'searchInput-' + componentId"
                    :placeholder="@js($searchPlaceholder)"
                    class="w-full px-3 py-2 border border-defaultborder dark:border-defaultborder/10 rounded focus:outline-none focus:ring-2 focus:ring-primary form-control bg-transparent"
                    x-model="searchQuery"
                    @input="filterOptions()"
                    @keydown.escape="closeDropdown()"
                >
            </div>
            
            <!-- Options List -->
            <ul class="reusable-dropdown-options-list {{ $maxHeight }} overflow-y-auto" style="max-height: 240px;">
                <!-- Regular Options -->
                <template x-for="(option, index) in filteredOptions" :key="index">
                    <li 
                        class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                        :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                        @click="toggleOption(option)"
                    >
                        {{-- Decorative indicator only — native checkboxes double-toggle with the row click.
                             Inline checked styles: Tailwind !bg-primary may be missing from the built CSS. --}}
                        <span
                            class="form-check-input shrink-0 inline-flex items-center justify-center"
                            style="pointer-events: none !important;"
                            :style="isSelected(option[valueField])
                                ? 'pointer-events: none !important; background-color: rgb(var(--primary)) !important; border-color: rgb(var(--primary)) !important;'
                                : 'pointer-events: none !important;'"
                            aria-hidden="true"
                        >
                            <svg
                                x-show="isSelected(option[valueField])"
                                class="w-2.5 h-2.5"
                                style="color: #fff;"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="3"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                            </svg>
                        </span>
                        <span class="text-defaulttextcolor dark:text-white flex-1" x-text="option[displayField]"></span>
                    </li>
                </template>
                
                <!-- Optgroups -->
                <template x-for="(group, groupIndex) in filteredOptgroups" :key="groupIndex">
                    <li>
                        <div class="px-3 py-2 font-semibold text-defaulttextcolor dark:text-white bg-gray-50 dark:bg-gray-800/50 border-b border-defaultborder dark:border-defaultborder/10">
                            <span x-text="group.label"></span>
                        </div>
                        <template x-for="(option, index) in group.options" :key="index">
                            <li 
                                class="px-6 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                                :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                                @click="toggleOption(option)"
                            >
                                <span
                                    class="form-check-input shrink-0 inline-flex items-center justify-center"
                                    style="pointer-events: none !important;"
                                    :style="isSelected(option[valueField])
                                        ? 'pointer-events: none !important; background-color: rgb(var(--primary)) !important; border-color: rgb(var(--primary)) !important;'
                                        : 'pointer-events: none !important;'"
                                    aria-hidden="true"
                                >
                                    <svg
                                        x-show="isSelected(option[valueField])"
                                        class="w-2.5 h-2.5"
                                        style="color: #fff;"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                </span>
                                <span class="text-defaulttextcolor dark:text-white flex-1" x-text="option[displayField]"></span>
                            </li>
                        </template>
                    </li>
                </template>
                
                <!-- No Results -->
                <template x-if="filteredOptions.length === 0 && filteredOptgroups.length === 0">
                    <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center">No options found</li>
                </template>
            </ul>
        </div>
        
        <!-- Hidden input: optional name for non-Livewire posts -->
        <input 
            type="hidden" 
            @if(!empty($name)) name="{{ $name }}" @endif
            :value="JSON.stringify(selectedValues)"
        >
        
        @if($helperText)
            <small class="text-muted d-block mt-1">{{ $helperText }}</small>
        @endif
        
        @if(filled($resolvedErrorKey))
            @error($resolvedErrorKey)
                <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
            @enderror
        @endif
    </div>
</div>

<style>
[x-cloak] { display: none !important; }

.reusable-dropdown-options-list {
    scrollbar-width: auto;
    scrollbar-color: #94a3b8 #e2e8f0;
}
.reusable-dropdown-options-list::-webkit-scrollbar { width: 8px; }
.reusable-dropdown-options-list::-webkit-scrollbar-track {
    background: #e2e8f0;
    border-radius: 4px;
}
.reusable-dropdown-options-list::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 4px;
}
.dark .reusable-dropdown-options-list {
    scrollbar-color: #475569 #334155;
}
.dark .reusable-dropdown-options-list::-webkit-scrollbar-track { background: #334155; }
.dark .reusable-dropdown-options-list::-webkit-scrollbar-thumb { background: #475569; }
</style>

