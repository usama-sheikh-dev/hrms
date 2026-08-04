<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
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
    'optgroupHeaderClass' => 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-textmuted dark:text-white/60 bg-gray-50 dark:bg-gray-800/50 border-b border-defaultborder dark:border-defaultborder/10',
]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter(([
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
    'optgroupHeaderClass' => 'px-3 py-2 text-xs font-semibold uppercase tracking-wide text-textmuted dark:text-white/60 bg-gray-50 dark:bg-gray-800/50 border-b border-defaultborder dark:border-defaultborder/10',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    // Create a stable component ID based on wireModel/name/label to prevent re-rendering issues
    $componentKey = $wireModel ?: ($name ?: ($label ?: 'unlabeled'));
    $componentId = 'multiselect-' . md5($componentKey);
    $name = $name ?? ($wireModel ? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel) : null);
?>

<div <?php if($colSpan): ?> class="<?php echo e($colSpan); ?>" <?php endif; ?>>
    <!--[if BLOCK]><![endif]--><?php if($label): ?>
        <label class="ti-form-label">
            <?php echo e($label); ?>

            <!--[if BLOCK]><![endif]--><?php if($required): ?>
                <span class="text-danger">*</span>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </label>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    
    <div class="relative" x-data="reusableMultiselect({
        componentId: <?php echo \Illuminate\Support\Js::from($componentId)->toHtml() ?>,
        wireModel: <?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>,
        selectedValues: [],
        options: <?php echo \Illuminate\Support\Js::from($options)->toHtml() ?>,
        optgroups: <?php echo \Illuminate\Support\Js::from($optgroups ?? [])->toHtml() ?>,
        valueField: <?php echo \Illuminate\Support\Js::from($valueField)->toHtml() ?>,
        displayField: <?php echo \Illuminate\Support\Js::from($displayField)->toHtml() ?>,
        placeholder: <?php echo \Illuminate\Support\Js::from($placeholder)->toHtml() ?>,
        defer: <?php echo \Illuminate\Support\Js::from($defer ?? true)->toHtml() ?>
    })" x-init="init()">
        
        <div 
            class="w-full form-control flex items-center justify-between bg-white border border-defaultborder dark:border-defaultborder/10 dark:bg-bodybg rounded cursor-pointer"
            style="min-height: 28px; padding: 2px 4px; cursor: pointer;"
            :class="{ 'border-primary': isOpen, 'border-danger': hasError }"
            @click.stop="toggleDropdown()"
        >
            <div class="flex-1 flex flex-wrap items-center gap-1 min-h-[24px] cursor-pointer">
                <template x-if="selectedValues.length === 0">
                    <span class="text-textmuted px-2 py-0.5 text-sm cursor-pointer" x-text="placeholder"></span>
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
                    :placeholder="<?php echo \Illuminate\Support\Js::from($searchPlaceholder)->toHtml() ?>"
                    class="w-full px-3 py-2 border border-defaultborder dark:border-defaultborder/10 rounded focus:outline-none focus:ring-2 focus:ring-primary form-control bg-transparent"
                    x-model="searchQuery"
                    @input="filterOptions()"
                    @keydown.escape="closeDropdown()"
                >
            </div>
            
            <!-- Options List -->
            <ul :class="<?php echo \Illuminate\Support\Js::from($maxHeight)->toHtml() ?> + ' overflow-y-auto'" style="max-height: 240px;">
                <!-- Regular Options -->
                <template x-for="(option, index) in filteredOptions" :key="index">
                    <li 
                        class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                        :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                        @click="toggleOption(option)"
                    >
                        <input 
                            type="checkbox" 
                            :checked="isSelected(option[valueField])"
                            class="form-check-input"
                            @change.stop="toggleOption(option)"
                        >
                        <span class="text-defaulttextcolor dark:text-white flex-1" x-text="option[displayField]"></span>
                    </li>
                </template>
                
                <!-- Optgroups -->
                <template x-for="(group, groupIndex) in filteredOptgroups" :key="groupIndex">
                    <li>
                        <div class="<?php echo e($optgroupHeaderClass); ?>">
                            <span x-text="group.label"></span>
                        </div>
                        <template x-if="!group.options || group.options.length === 0">
                            <div class="px-6 py-2 text-sm text-textmuted dark:text-white/50 italic">No record found.</div>
                        </template>
                        <template x-for="(option, index) in group.options" :key="index">
                            <li 
                                class="px-6 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors flex items-center gap-2"
                                :class="{ 'bg-primary/10 dark:bg-primary/20': isSelected(option[valueField]) }"
                                @click="toggleOption(option)"
                            >
                                <input 
                                    type="checkbox" 
                                    :checked="isSelected(option[valueField])"
                                    class="form-check-input"
                                    @change.stop="toggleOption(option)"
                                >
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
        
        <!-- Hidden Input for form submission -->
        <!-- Store JSON string of selected values (works for both Livewire and Alpine-only forms) -->
        <input 
            type="hidden" 
            <?php if(!empty($name)): ?> name="<?php echo e($name); ?>" <?php endif; ?>
            :value="JSON.stringify(selectedValues)"
        >
        
        <!--[if BLOCK]><![endif]--><?php if($helperText): ?>
            <small class="text-muted d-block mt-1"><?php echo e($helperText); ?></small>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        
        <!--[if BLOCK]><![endif]--><?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
            <div class="text-danger text-xs mt-1"><?php echo e($message); ?></div>
        <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>



<style>
[x-cloak] { display: none !important; }
</style>

<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-multiselect-dropdown.blade.php ENDPATH**/ ?>