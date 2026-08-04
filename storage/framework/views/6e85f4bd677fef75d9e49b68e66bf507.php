<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '',
    'label' => 'Contact Number',
    'required' => false,
    'errorKey' => null,
    'type' => 'mobile', // mobile | telephone
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][mobile_number]`)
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
    'wireModel' => '',
    'label' => 'Contact Number',
    'required' => false,
    'errorKey' => null,
    'type' => 'mobile', // mobile | telephone
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][mobile_number]`)
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $config = [
        'mobile' => [
            'placeholder' => '0300-1234567',
            'maxlength' => 12,
            'maxDigits' => 11,
            'splitAt' => 4,
            'helperText' => 'Format: xxxx-xxxxxxx (11 digits)',
        ],
        'telephone' => [
            'placeholder' => '042-1234567',
            'maxlength' => 11,
            'maxDigits' => 10,
            'splitAt' => 3,
            'helperText' => 'Format: xxx-xxxxxxx (10 digits)',
        ],
    ];

    $formatConfig = $config[$type] ?? $config['mobile'];
?>

<div class="<?php echo e($colSpan); ?>">
    <label class="ti-form-label">
        <?php echo e($label); ?>

        <!--[if BLOCK]><![endif]--><?php if($required): ?>
            <span class="text-danger">*</span>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </label>

    <?php
        $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
        $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
    ?>

    <input
        type="text"
        <?php if(!empty($wireModel)): ?> wire:model.defer="<?php echo e($wireModel); ?>" <?php endif; ?>
        <?php if(!$hasExplicitNameAttr && !empty($name)): ?> name="<?php echo e($name); ?>" <?php endif; ?>
        <?php if(!empty($alpineName)): ?> x-bind:name="<?php echo e($alpineName); ?>" <?php endif; ?>
        <?php if(!empty($name)): ?> data-field-name="<?php echo e($name); ?>" <?php endif; ?>
        data-validation-type="<?php echo e($type); ?>"
        data-validation-digits="<?php echo e($formatConfig['maxDigits']); ?>"
        data-required="<?php echo e($required ? 'true' : 'false'); ?>"
        class="form-control <?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger ring-2 ring-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
        style="padding: 0.6rem 0.75rem !important;"
        placeholder="<?php echo e($formatConfig['placeholder']); ?>"
        maxlength="<?php echo e($formatConfig['maxlength']); ?>"
        <?php echo e($attributes->merge([])); ?>

        x-data="{
            fieldName: <?php echo \Illuminate\Support\Js::from($name)->toHtml() ?>,
            label: <?php echo \Illuminate\Support\Js::from($label)->toHtml() ?>,
            required: <?php echo \Illuminate\Support\Js::from($required)->toHtml() ?>,
            expectedDigits: <?php echo e($formatConfig['maxDigits']); ?>,
            validationError: null,
            
            formatValue(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > <?php echo e($formatConfig['splitAt']); ?>) {
                    return digits.slice(0, <?php echo e($formatConfig['splitAt']); ?>) + '-' +
                           digits.slice(<?php echo e($formatConfig['splitAt']); ?>);
                }
                return digits;
            },

            validate(digits) {
                // Reset error
                this.validationError = null;
                
                // If field is required, must have digits
                if (this.required && !digits) {
                    this.validationError = this.label + ' is required.';
                    return false;
                }
                
                // If digits provided, must be exact length
                if (digits && digits.length !== this.expectedDigits) {
                    this.validationError = this.label + ' must be exactly ' + this.expectedDigits + ' digits.';
                    return false;
                }
                
                return true;
            },

            emitValidation(digits, isValid) {
                // Emit custom event for parent form validation
                const event = new CustomEvent('contact-number-validated', {
                    bubbles: true,
                    detail: {
                        field: this.fieldName,
                        isValid: isValid,
                        message: this.validationError,
                        digits: digits
                    }
                });
                this.$el.dispatchEvent(event);
            },

            handleInput(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length > <?php echo e($formatConfig['maxDigits']); ?>) {
                    digits = digits.slice(0, <?php echo e($formatConfig['maxDigits']); ?>);
                }
                const formatted = this.formatValue(digits);
                e.target.value = formatted;
                
                // Update Livewire only when wireModel exists
                if (this.$wire && <?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?>) {
                    this.$wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, formatted, false);
                }
                
                // Validate and emit
                const isValid = this.validate(digits);
                this.emitValidation(digits, isValid);
            },

            handleFocus(e) {
                if (e.target.value && !e.target.value.includes('-')) {
                    e.target.value = this.formatValue(e.target.value);
                }
            },

            handleBlur(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length <= <?php echo e($formatConfig['maxDigits']); ?>) {
                    const formatted = this.formatValue(digits);
                    e.target.value = formatted;
                    if (this.$wire && <?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?>) {
                        this.$wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, formatted, false);
                    }
                }
                
                // Validate on blur (final check)
                const isValid = this.validate(digits);
                this.emitValidation(digits, isValid);
            }
        }"

        x-init="$nextTick(() => {
            if (<?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?> && $wire) {
                let value = $wire.get(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>) || '';
                if (value) {
                    if (value.includes('-')) {
                        $el.value = value;
                    } else {
                        $el.value = formatValue(value);
                        $wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, $el.value, false);
                    }
                }
            }
        })"

        x-on:input="handleInput($event)"
        x-on:focus="handleFocus($event)"
        x-on:blur="handleBlur($event)"
        x-bind:class="(typeof validationError !== 'undefined' && validationError) ? 'border-danger ring-2 ring-red-500' : ''"
        <?php if($required): ?> required <?php endif; ?>
    >

    
    <template x-if="typeof validationError !== 'undefined' && validationError">
        <div class="text-danger text-sm mt-1 block font-medium" x-text="validationError"></div>
    </template>

    
    <!--[if BLOCK]><![endif]--><?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <span class="text-danger text-sm mt-1 block font-medium">
            <?php echo e($message); ?>

        </span>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->

    <small class="text-muted">
        <?php echo e($formatConfig['helperText']); ?>

    </small>

    <?php echo e($slot); ?>

</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-contact-number.blade.php ENDPATH**/ ?>