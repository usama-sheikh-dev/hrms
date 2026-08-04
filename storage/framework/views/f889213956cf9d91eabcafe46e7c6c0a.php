<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'options' => [], // Array of items to display
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'subDisplayField' => null, // Optional secondary field to display (e.g., organization)
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'placeholder' => 'Select Option',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'disabled' => false, // Whether the dropdown is disabled
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'reactive' => false, // If true, uses wire:model.live (for dependent dropdowns that need immediate server calls)
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'room.classroom_floor')
    'alpineName' => null,  // Alpine expression for dynamic name (e.g., `classrooms[${index}][classroom_floor]`)
    'infoText' => null, // Optional help text for info icon tooltip
    /** Server-side value so Alpine shows the label before wire:model.defer hydrates the hidden input */
    'initialValue' => null,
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
    'valueField' => 'id', // Field name to use as value
    'displayField' => 'name', // Field name to display as primary text
    'subDisplayField' => null, // Optional secondary field to display (e.g., organization)
    'wireModel' => '', // Wire model binding (e.g., 'data.field_name')
    'placeholder' => 'Select Option',
    'searchPlaceholder' => 'Search...',
    'maxHeight' => 'max-h-60', // Max height class for dropdown
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.field_name')
    'colSpan' => 'xl:col-span-12 col-span-12', // Default to full width
    'disabled' => false, // Whether the dropdown is disabled
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'reactive' => false, // If true, uses wire:model.live (for dependent dropdowns that need immediate server calls)
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'room.classroom_floor')
    'alpineName' => null,  // Alpine expression for dynamic name (e.g., `classrooms[${index}][classroom_floor]`)
    'infoText' => null, // Optional help text for info icon tooltip
    /** Server-side value so Alpine shows the label before wire:model.defer hydrates the hidden input */
    'initialValue' => null,
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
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
?>

<div <?php if($colSpan): ?> class="<?php echo e($colSpan); ?>" <?php endif; ?>>
<div class="relative" 
    x-data="reusableDropdown({
        componentId: <?php echo \Illuminate\Support\Js::from($wireModel ? $componentId : null)->toHtml() ?>,
        wireModel: <?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>,
        selectedValue: <?php echo \Illuminate\Support\Js::from($initialValue)->toHtml() ?>,
        alpineModel: <?php echo \Illuminate\Support\Js::from($alpineModel)->toHtml() ?>,
        options: <?php echo \Illuminate\Support\Js::from($options)->toHtml() ?>,
        valueField: <?php echo \Illuminate\Support\Js::from($valueField)->toHtml() ?>,
        displayField: <?php echo \Illuminate\Support\Js::from($displayField)->toHtml() ?>,
        subDisplayField: <?php echo \Illuminate\Support\Js::from($subDisplayField)->toHtml() ?>,
        initialDisabled: <?php echo \Illuminate\Support\Js::from($disabled)->toHtml() ?>,
        reactive: <?php echo \Illuminate\Support\Js::from($reactive)->toHtml() ?>
    })" 
    x-init="init()">
    <!--[if BLOCK]><![endif]--><?php if($label): ?>
        <label class="ti-form-label">
            <?php echo e($label); ?>

            <!--[if BLOCK]><![endif]--><?php if($infoText): ?>
                <?php if (isset($component)) { $__componentOriginalec15eb680f75fe3c6374def7494cba23 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalec15eb680f75fe3c6374def7494cba23 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.field-info-icon','data' => ['text' => $infoText]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('field-info-icon'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['text' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($infoText)]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalec15eb680f75fe3c6374def7494cba23)): ?>
<?php $attributes = $__attributesOriginalec15eb680f75fe3c6374def7494cba23; ?>
<?php unset($__attributesOriginalec15eb680f75fe3c6374def7494cba23); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalec15eb680f75fe3c6374def7494cba23)): ?>
<?php $component = $__componentOriginalec15eb680f75fe3c6374def7494cba23; ?>
<?php unset($__componentOriginalec15eb680f75fe3c6374def7494cba23); ?>
<?php endif; ?>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
            <!--[if BLOCK]><![endif]--><?php if($required): ?>
                <span class="text-danger">*</span>
            <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
        </label>
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    
    <button 
        type="button"
        @click.stop="toggleDropdown()"
        :disabled="isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null"
        style="box-sizing: border-box; height: 38px; min-height: 38px; max-height: 38px; padding: 0 0.75rem !important;"
        class="w-full form-control text-left flex items-center gap-2 overflow-hidden bg-white border border-defaultborder dark:border-defaultborder/10 dark:bg-bodybg"
        :class="{ 'border-primary': isOpen, 'border-danger': hasError || <?php echo \Illuminate\Support\Js::from($errors->has($errorKey ?? $wireModel))->toHtml() ?>, 'opacity-70 cursor-not-allowed': isViewOnly || isDisabled || $el.closest('.view-only-mode') !== null }"
    >
        <span class="min-w-0 flex-1 truncate text-start leading-none text-defaulttextcolor dark:text-white" x-text="selectedTitle || <?php echo \Illuminate\Support\Js::from($placeholder)->toHtml() ?>"></span>
        <svg class="h-4 w-4 shrink-0 transition-transform text-textmuted" :class="{ 'rotate-180': isOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
    </button>
    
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

    <?php echo e($slot); ?>

    
    <div 
        :id="'dropdownMenu-' + domId"
        class="w-full bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 rounded shadow-lg"
        :class="{
            'absolute': !floatingMenu,
            'mt-2 mb-0': !floatingMenu && !showAbove,
            'mb-2 mt-0': !floatingMenu && showAbove
        }"
        :style="menuPanelStyle + (showAbove && !floatingMenu ? '; bottom: 100%; top: auto;' : (!floatingMenu ? '; top: 100%; bottom: auto;' : ''))"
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
            :placeholder="<?php echo \Illuminate\Support\Js::from($searchPlaceholder)->toHtml() ?>"
            class="w-full px-3 py-2 border-b border-defaultborder dark:border-defaultborder/10 focus:outline-none form-control bg-transparent"
            x-model="searchQuery"
            @input="filterOptions()"
            @keydown.escape="closeDropdown()"
        >
        <ul class="reusable-dropdown-options-list <?php echo e($maxHeight); ?> overflow-y-auto" style="max-height: 240px;">
            <template x-for="(option, index) in filteredOptions" :key="index">
                <li 
                    class="px-3 py-2 hover:bg-gray-100 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                    :data-value="option[valueField]"
                    @click="selectOption(option)"
                >
                    <div class="text-defaulttextcolor dark:text-white" x-text="option[displayField]"></div>
                    <template x-if="subDisplayField && option[subDisplayField]">
                        <div class="text-xs text-textmuted dark:text-white/50" x-text="option[subDisplayField]"></div>
                    </template>
                </li>
            </template>
            <template x-if="filteredOptions.length === 0">
                <li class="px-3 py-2 text-textmuted dark:text-white/50 text-center">No options found</li>
            </template>
        </ul>
    </div>
    
    
    
    
    <!--[if BLOCK]><![endif]--><?php if($wireModel): ?>
        <!--[if BLOCK]><![endif]--><?php if($reactive): ?>
            <input type="hidden" wire:model.live="<?php echo e($wireModel); ?>" name="<?php echo e($name); ?>" x-ref="hiddenInput">
        <?php else: ?>
            <input type="hidden" wire:model.defer="<?php echo e($wireModel); ?>" name="<?php echo e($name); ?>" x-ref="hiddenInput">
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    <?php else: ?>
        
        <input
            type="hidden"
            x-ref="hiddenInput"
            <?php if(!empty($alpineModel)): ?>
                x-model="<?php echo e($alpineModel); ?>"
            <?php else: ?>
                :value="selectedValue"
            <?php endif; ?>
            <?php if(!empty($alpineName)): ?> x-bind:name="<?php echo e($alpineName); ?>" <?php elseif(!empty($name)): ?> name="<?php echo e($name); ?>" <?php endif; ?>
        >
    <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </div>
</div>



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
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-dropdown.blade.php ENDPATH**/ ?>