@props([
    'options' => [], // Array of items to display
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'subDisplayField' => null, // Optional secondary field to display (e.g., organization)
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'placeholder' => 'Select Option',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'labelClass' => 'ti-form-label',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'disabled' => false, // Whether the dropdown is disabled
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'reactive' => false, // If true, uses wire:model.live (for dependent dropdowns that need immediate server calls)
    'liveDebounceMs' => null, // Optional debounce for reactive dropdowns (e.g. 200) — keeps list filters snappy under Livewire queueing
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'room.classroom_floor')
    'alpineName' => null,  // Alpine expression for dynamic name (e.g., `classrooms[${index}][classroom_floor]`)
    'infoText' => null, // Optional help text for info icon tooltip
    /** Server-side value so Alpine shows the label before wire:model.defer hydrates the hidden input */
    'initialValue' => null,
])

@php
    // Create a stable component ID when Livewire is used; for Alpine-only mode generate a collision-proof id.
    // NOTE: On Windows, `uniqid()` may collide within the same render under high speed, so use random_bytes.
    $componentId = $wireModel
        ? ('dropdown-' . md5($wireModel . '-' . ($label ?: 'unlabeled')))
        : ('dropdown-' . (function () {
            try {
                return bin2hex(random_bytes(6));
            } catch (\Throwable $e) {
                return str_replace('.', '', uniqid('', true));
            }
        })());
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $resolvedErrorKey = $errorKey ?? $wireModel;
    $liveDebounceMs = is_numeric($liveDebounceMs) ? max(0, (int) $liveDebounceMs) : null;
    $reactiveWireModelDirective = $reactive
        ? ($liveDebounceMs !== null && $liveDebounceMs > 0
            ? 'wire:model.live.debounce.'.$liveDebounceMs.'ms'
            : 'wire:model.live')
        : 'wire:model.defer';
@endphp

<div
    @if($colSpan) class="{{ $colSpan }} min-w-0" @endif
    @if(filled($resolvedErrorKey))
        x-bind:class="typeof ctlErrClass === 'function' ? ctlErrClass(@js($resolvedErrorKey)) : ''"
    @endif
>
<div class="relative"
    data-dropdown-options='@json($options)'
    x-data="reusableDropdown({
        componentId: @js($wireModel ? $componentId : null),
        wireModel: @js($wireModel),
        selectedValue: @js($initialValue),
        alpineModel: @js($alpineModel),
        options: @js($options),
        placeholder: @js($placeholder),
        valueField: @js($valueField),
        displayField: @js($displayField),
        subDisplayField: @js($subDisplayField),
        initialDisabled: @js($disabled),
        reactive: @js($reactive),
        fieldName: @js($resolvedErrorKey),
        required: @js((bool) $required)
    })"
    x-init="init()">
    @if($label)
        <label class="{{ $labelClass }}">
            {{ $label }}
            @if($infoText)
                <x-field-info-icon :text="$infoText" />
            @endif
            {{-- Always in DOM so cascade/JS can toggle without remorph (posting create empty → select scope). --}}
            <span class="text-danger" data-hrms-required-star x-show="required" x-cloak>*</span>
        </label>
    @endif
    
    <button 
        type="button"
        @click.stop="toggleDropdown()"
        :disabled="isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null"
        style="box-sizing: border-box; height: 38px; min-height: 38px; max-height: 38px; padding: 0 0.75rem !important;"
        class="w-full form-control text-left flex items-center gap-2 overflow-hidden bg-white border border-defaultborder dark:border-defaultborder/10 dark:bg-bodybg"
        :class="{
            'border-primary': isOpen,
            'border-danger': hasError || @js($errors->has($resolvedErrorKey)),
            'opacity-70 cursor-not-allowed': isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null
        }"
    >
        <span class="min-w-0 flex-1 truncate text-start leading-none text-defaulttextcolor dark:text-white" x-text="closedButtonLabel()"></span>
        <svg class="h-4 w-4 shrink-0 transition-transform text-textmuted" :class="{ 'rotate-180': isOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    
    {{ $slot }}
    
    <div 
        :id="'dropdownMenu-' + domId"
        class="w-full bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded shadow-lg"
        :class="{
            'absolute': !floatingMenu,
            'mt-2 mb-0': !floatingMenu && !showAbove,
            'mb-2 mt-0': !floatingMenu && showAbove,
            'pointer-events-none': !isOpen
        }"
        :style="menuPanelStyle + (showAbove && !floatingMenu ? '; bottom: 100%; top: auto;' : (!floatingMenu ? '; top: 100%; bottom: auto;' : '')) + (!isOpen ? '; pointer-events: none;' : '')"
        x-show="isOpen"
        x-cloak
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        style="display: none; z-index: 9999;"
        @click.stop
    >
        <input 
            type="text" 
            :id="'searchInput-' + domId"
            :placeholder="@js($searchPlaceholder)"
            class="w-full px-3 py-2 border-b border-defaultborder dark:border-defaultborder/10 focus:outline-none form-control bg-transparent"
            x-model="searchQuery"
            @input="filterOptions()"
            @keydown.escape="closeDropdown()"
        >
        <ul class="reusable-dropdown-options-list {{ $maxHeight }} overflow-y-auto" style="max-height: 240px;">
            <template x-for="(option, index) in filteredOptions" :key="index">
                <li 
                    class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                    :data-value="option[valueField]"
                    @mousedown.prevent.stop="selectOption(option)"
                    @click.prevent.stop="selectOption(option)"
                >
                    <div class="text-defaulttextcolor dark:text-white" x-text="option[displayField]"></div>
                    <template x-if="subDisplayField && option[subDisplayField]">
                        <div class="text-xs text-textmuted dark:text-white/50" x-text="option[subDisplayField]"></div>
                    </template>
                </li>
            </template>
            <template x-if="filteredOptions.length === 0">
                <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center" x-text="emptyOptionsLabel()"></li>
            </template>
        </ul>
    </div>
    
    {{-- Hidden input with conditional wire:model binding --}}
    {{-- reactive=true: uses wire:model.live (for dependent dropdowns that need immediate server calls) --}}
    {{-- reactive=false: uses wire:model.defer (for stepper forms, no server calls until save) --}}
    @if($wireModel)
        @if($reactive)
            <input
                type="hidden"
                {{ $reactiveWireModelDirective }}="{{ $wireModel }}"
                name="{{ $name }}"
                value="{{ $initialValue !== null && $initialValue !== '' ? $initialValue : '' }}"
                x-ref="hiddenInput"
            >
        @else
            <input
                type="hidden"
                wire:model.defer="{{ $wireModel }}"
                name="{{ $name }}"
                value="{{ $initialValue !== null && $initialValue !== '' ? $initialValue : '' }}"
                x-ref="hiddenInput"
            >
        @endif
    @else
        {{-- alpineModel: x-model only (avoid :value fighting nested parent bindings). --}}
        <input
            type="hidden"
            x-ref="hiddenInput"
            @if(!empty($alpineModel))
                x-model="{{ $alpineModel }}"
            @else
                :value="selectedValue"
            @endif
            @if(!empty($alpineName)) x-bind:name="{{ $alpineName }}" @elseif(!empty($name)) name="{{ $name }}" @endif
        >
    @endif
    </div>
    @error($resolvedErrorKey)
        <div class="text-danger text-xs mt-1 font-normal">{{ $message }}</div>
    @enderror
    @if(! $errors->has($resolvedErrorKey) && filled($resolvedErrorKey))
        <template x-if="typeof showErr === 'function' && showErr(@js($resolvedErrorKey))">
            <span class="text-danger text-xs mt-1 block font-normal" x-text="showErr(@js($resolvedErrorKey))"></span>
        </template>
    @endif
</div>

{{-- reusableDropdown() is provided by resources/js/components/reusableDropdown.js (Vite bundle) --}}

<style>
[x-cloak] { display: none !important; }

/* Visible scrollbar when option list is long */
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
