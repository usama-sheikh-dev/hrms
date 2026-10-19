@props([
    'options' => [], // Array of items to display
    'optgroups' => [], // Array of optgroups with label and options
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'name' => null, // HTML name attribute for Alpine-only forms (e.g., 'assessorIds')
    'placeholder' => 'Select Options',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'helperText' => 'Hold Ctrl/Cmd to select multiple options.',
    'defer' => true, // If true, uses wire:model.defer (no server calls on selection), if false uses $wire.set() (immediate sync)
    /** When true, show a one-line summary instead of removable chips (list/report filters). */
    'summaryTrigger' => false,
    /** e.g. "wing" → "1 wing selected" */
    'summarySingular' => '',
    /** e.g. "wings" → "4 wings selected" */
    'summaryPlural' => '',
    'optgroupHeaderClass' => 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-textmuted dark:text-white/60 bg-gray-50 dark:bg-gray-800/50 border-b border-defaultborder dark:border-defaultborder/10',
])

@php
    // Create a stable component ID based on wireModel/name/label to prevent re-rendering issues
    $componentKey = $wireModel ?: ($name ?: ($label ?: 'unlabeled'));
    $componentId = 'multiselect-' . md5($componentKey);
    $name = $name ?? ($wireModel ? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel) : null);
    // Escape for HTML attribute so & / quotes in labels do not break JSON.parse.
    $optionsJson = e(json_encode(array_values($options ?? []), JSON_UNESCAPED_UNICODE));
    $optgroupsJson = e(json_encode(array_values($optgroups ?? []), JSON_UNESCAPED_UNICODE));
    $summarySingular = trim((string) $summarySingular);
    $summaryPlural = trim((string) ($summaryPlural !== '' ? $summaryPlural : ($summarySingular !== '' ? $summarySingular.'s' : '')));
@endphp

<div @if($colSpan) class="{{ $colSpan }}" @endif>
    @if($label)
        <label class="ti-form-label">
            {{ $label }}
            @if($required)
                <span class="text-danger">*</span>
            @endif
        </label>
    @endif
    
    {{-- wire:ignore.self: Livewire may update data-* options, but must not morph Alpine-rendered <li>s
         (that strips labels and leaves empty checkboxes after cascade filter changes). --}}
    <div
        class="relative"
        wire:ignore.self
        data-dropdown-options="{{ $optionsJson }}"
        data-dropdown-optgroups="{{ $optgroupsJson }}"
        x-data="reusableMultiselect({
        componentId: @js($componentId),
        wireModel: @js($wireModel),
        selectedValues: [],
        options: @js(array_values($options ?? [])),
        optgroups: @js(array_values($optgroups ?? [])),
        valueField: @js($valueField),
        displayField: @js($displayField),
        placeholder: @js($placeholder),
        defer: @js($defer ?? true)
    })" x-init="init()">
        
        <div 
            class="w-full form-control flex items-center justify-between bg-white border border-defaultborder dark:border-defaultborder/10 dark:bg-bodybg rounded cursor-pointer"
            style="min-height: 28px; padding: 2px 4px; cursor: pointer;"
            :class="{ 'border-primary': isOpen, 'border-danger': hasError }"
            @click.stop="toggleDropdown()"
        >
            <div @class([
                'flex-1 flex items-center gap-1 min-h-[24px] min-w-0 cursor-pointer',
                'flex-nowrap overflow-hidden' => $summaryTrigger,
                'flex-wrap' => ! $summaryTrigger,
            ])>
                <template x-if="selectedValues.length === 0">
                    <span
                        @class([
                            'px-2 py-0.5 text-sm cursor-pointer whitespace-nowrap truncate',
                            /* Match reusable-dropdown closed label (All Office Types) in list/report filters */
                            'min-w-0 flex-1 text-start leading-none text-defaulttextcolor dark:text-white' => $summaryTrigger,
                            'text-textmuted' => ! $summaryTrigger,
                        ])
                        x-text="placeholder"
                    ></span>
                </template>
                @if ($summaryTrigger)
                    <template x-if="selectedValues.length > 0">
                        <span
                            class="px-2 py-0.5 text-sm text-defaulttextcolor dark:text-white cursor-pointer whitespace-nowrap truncate"
                            x-text="(() => {
                                const n = selectedValues.length;
                                @if ($summarySingular !== '')
                                    return n === 1
                                        ? ('1 ' + @js($summarySingular) + ' selected')
                                        : (n + ' ' + @js($summaryPlural) + ' selected');
                                @else
                                    return n === 1 ? '1 selected' : (n + ' selected');
                                @endif
                            })()"
                        ></span>
                    </template>
                @else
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
                @endif
            </div>
            <button 
                type="button"
                class="flex-shrink-0 p-2 hover:bg-gray-100 dark:hover:bg-gray-800 rounded transition-colors cursor-pointer"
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
            <ul :class="@js($maxHeight) + ' overflow-y-auto'" style="max-height: 240px;">
                <!-- Regular Options -->
                <template x-for="option in filteredOptions" :key="String(option[valueField])">
                    <li 
                        class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                        :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                        :data-value="option[valueField]"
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
                <template x-for="(group, groupIndex) in filteredOptgroups" :key="'g-'+groupIndex+'-'+(group.label || '')">
                    <li>
                        <div class="{{ $optgroupHeaderClass }}">
                            <span x-text="group.label"></span>
                        </div>
                        <template x-if="!group.options || group.options.length === 0">
                            <div class="px-6 py-2 text-sm text-textmuted dark:text-white/50 italic">No record found.</div>
                        </template>
                        <template x-for="option in group.options" :key="String(option[valueField])">
                            <li 
                                class="px-6 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                                :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                                :data-value="option[valueField]"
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
                <template x-if="(!filteredOptions || filteredOptions.length === 0) && (!filteredOptgroups || filteredOptgroups.length === 0)">
                    <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center">No options found</li>
                </template>
            </ul>
        </div>
        
        <!-- Hidden Input for form submission -->
        <!-- Store JSON string of selected values (works for both Livewire and Alpine-only forms) -->
        <input 
            type="hidden" 
            @if(!empty($name)) name="{{ $name }}" @endif
            :value="JSON.stringify(selectedValues)"
        >
        
        @if($helperText)
            <small class="text-muted d-block mt-1">{{ $helperText }}</small>
        @endif
        
        @error($errorKey ?? $wireModel)
            <div class="text-danger text-xs mt-1">{{ $message }}</div>
        @enderror
    </div>
</div>

{{-- reusableMultiselect() is provided by resources/js/components/reusableMultiselect.js (Vite bundle) --}}

<style>
[x-cloak] { display: none !important; }
</style>

