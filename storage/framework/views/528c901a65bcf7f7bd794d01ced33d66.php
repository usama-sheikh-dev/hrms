<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '',
    'label' => 'CNIC',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    // Store format for Livewire: 'digits' (default) stores 13 digits, 'formatted' stores xxxxx-xxxxxxx-x
    'storeFormat' => 'digits',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][staff_cnic]`)
    'blurDispatchEvent' => null, // Optional: dispatch this event on blur with { digits } (e.g. 'teacher-cnic-blur')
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
    'label' => 'CNIC',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    // Store format for Livewire: 'digits' (default) stores 13 digits, 'formatted' stores xxxxx-xxxxxxx-x
    'storeFormat' => 'digits',
    'name' => null, // Optional HTML name attribute (auto-generated from wireModel)
    'alpineName' => null, // Alpine expression for dynamic name (e.g., `staff_members[${index}][staff_cnic]`)
    'blurDispatchEvent' => null, // Optional: dispatch this event on blur with { digits } (e.g. 'teacher-cnic-blur')
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $name = $name ?? (str_starts_with($wireModel, 'data.') ? str_replace('data.', '', $wireModel) : $wireModel);
    $hasExplicitNameAttr = $attributes->has('name') || $attributes->has(':name') || $attributes->has('x-bind:name');
?>

<div class="<?php echo e($colSpan); ?>">
    <label class="ti-form-label">
        <?php echo e($label); ?>

        <!--[if BLOCK]><![endif]--><?php if($required): ?>
            <span class="text-danger">*</span>
        <?php endif; ?><!--[if ENDBLOCK]><![endif]-->
    </label>

    <div
        x-data="{
            formatCNIC(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > 13) {
                    digits = digits.substring(0, 13);
                }
                let formatted = '';
                if (digits.length <= 5) {
                    formatted = digits;
                } else if (digits.length <= 12) {
                    formatted = digits.substring(0, 5) + '-' + digits.substring(5);
                } else {
                    formatted = digits.substring(0, 5) + '-' + digits.substring(5, 12) + '-' + digits.substring(12, 13);
                }
                return formatted;
            },
            getDigits(value) {
                if (!value) return '';
                let digits = String(value).replace(/[^0-9]/g, '');
                if (digits.length > 13) digits = digits.substring(0, 13);
                return digits;
            },
            handleInput(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length > 13) {
                    digits = digits.substring(0, 13);
                }
                const formatted = this.formatCNIC(digits);
                e.target.value = formatted;
                if (this.$wire && <?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?>) {
                    this.$wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, formatted, false);
                }
            },
            handleFocus(e) {
                if (e.target.value && !e.target.value.includes('-')) {
                    e.target.value = this.formatCNIC(e.target.value);
                }
            },
            handleBlur(e) {
                let digits = e.target.value.replace(/[^0-9]/g, '');
                if (digits.length <= 13) {
                    const formatted = this.formatCNIC(digits);
                    e.target.value = formatted;
                    if (this.$wire && <?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?>) {
                        this.$wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, formatted, false);
                    }
                }
                <?php if(!empty($blurDispatchEvent)): ?>
                if (digits.length === 13) {
                    this.$dispatch(<?php echo \Illuminate\Support\Js::from($blurDispatchEvent)->toHtml() ?>, { digits: digits });
                }
                <?php endif; ?>
            },
            initCnicInput(el) {
                if (<?php echo \Illuminate\Support\Js::from((bool) $wireModel)->toHtml() ?> && this.$wire) {
                    this.$nextTick(() => {
                        let value = this.$wire.get(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>) || '';
                        if (value) {
                            if (String(value).includes('-')) {
                                el.value = value;
                            } else {
                                const digits = this.getDigits(value);
                                el.value = this.formatCNIC(digits);
                                this.$wire.set(<?php echo \Illuminate\Support\Js::from($wireModel)->toHtml() ?>, el.value, false);
                            }
                        }
                    });
                }
            }
        }"
    >
        <input
            type="text"
            <?php if(!empty($wireModel)): ?> wire:model.defer="<?php echo e($wireModel); ?>" <?php endif; ?>
            <?php if(!$hasExplicitNameAttr && !empty($name)): ?> name="<?php echo e($name); ?>" <?php endif; ?>
            <?php if(!empty($alpineName)): ?> x-bind:name="<?php echo e($alpineName); ?>" <?php endif; ?>
            <?php if(!empty($name)): ?> data-field-name="<?php echo e($name); ?>" <?php endif; ?>
            class="form-control <?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger ring-2 ring-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
            style="padding: 0.6rem 0.75rem !important;"
            placeholder="xxxxx-xxxxxxx-x"
            maxlength="15"
            <?php echo e($attributes->merge([])); ?>

            x-init="initCnicInput($el)"
            x-on:input="handleInput($event)"
            x-on:focus="handleFocus($event)"
            x-on:blur="handleBlur($event)"
            <?php if($required): ?> required <?php endif; ?>
        >
    </div>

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

    <?php echo e($slot); ?>


    <small class="text-muted">
        Format: xxxxx-xxxxxxx-x (13 digits)
    </small>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-cnic-field.blade.php ENDPATH**/ ?>