<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'wireModel' => '', // Wire model binding (e.g., 'data.date_field')
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'data.account_opening_date')
    'alpineName' => null, // Alpine name expression (e.g., `'account_opening_date'`)
    'name' => null, // HTML name attribute (for form submission)
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.date_field')
    'placeholder' => 'dd-mm-yyyy',
    'maxDate' => 'today', // 'today', date string, or null to allow all future dates
    'minDate' => null, // 'today', date string, or null
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12',
    'id' => null, // Custom ID (auto-generated if not provided)
    'onChange' => null, // Optional callback function name
    'infoText' => null, // Optional help text for info icon tooltip
    'wireLive' => false, // When true, sync to Livewire immediately (for filter/report pages)
    'reactive' => false, // Alias of wireLive (HRMS call sites); either enables live sync
    'minDateWireModel' => null, // Livewire property to use as dynamic minDate (e.g. dateFrom for dateTo)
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
    'wireModel' => '', // Wire model binding (e.g., 'data.date_field')
    'alpineModel' => null, // Alpine model expression for Alpine-only forms (e.g., 'data.account_opening_date')
    'alpineName' => null, // Alpine name expression (e.g., `'account_opening_date'`)
    'name' => null, // HTML name attribute (for form submission)
    'label' => '',
    'required' => false,
    'errorKey' => null, // Error key for validation (e.g., 'data.date_field')
    'placeholder' => 'dd-mm-yyyy',
    'maxDate' => 'today', // 'today', date string, or null to allow all future dates
    'minDate' => null, // 'today', date string, or null
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12',
    'id' => null, // Custom ID (auto-generated if not provided)
    'onChange' => null, // Optional callback function name
    'infoText' => null, // Optional help text for info icon tooltip
    'wireLive' => false, // When true, sync to Livewire immediately (for filter/report pages)
    'reactive' => false, // Alias of wireLive (HRMS call sites); either enables live sync
    'minDateWireModel' => null, // Livewire property to use as dynamic minDate (e.g. dateFrom for dateTo)
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<?php
    $fieldId = $id ?? 'date_' . md5($wireModel . ($name ?? ''));
    $fieldName = $name ?? str_replace('data.', '', $wireModel);
    $wireLive = $wireLive || $reactive;
    
    // Normalize maxDate: if explicitly null or empty, don't set maxDate (allow all future dates)
    // Otherwise use the provided value or default to 'today'
    $shouldSetMaxDate = ($maxDate !== null && $maxDate !== '' && $maxDate !== 'null');
    $shouldSetMinDate = ($minDate !== null && $minDate !== '' && $minDate !== 'null');
    $wireLiveJs = $wireLive ? 'true' : 'false';
?>

<div class="<?php echo e($colSpan); ?>" x-data="{ isViewOnly: false }" x-init="isViewOnly = $el.closest('.view-only-mode') !== null">
    <label class="ti-form-label" for="<?php echo e($fieldId); ?>">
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
    <input
        type="text"
        id="<?php echo e($fieldId); ?>"
        <?php if(!empty($wireModel)): ?> <?php if($wireLive): ?> wire:model.live="<?php echo e($wireModel); ?>" <?php else: ?> wire:model.defer="<?php echo e($wireModel); ?>" <?php endif; ?> <?php endif; ?>
        <?php if(!empty($alpineModel)): ?> x-model="<?php echo e($alpineModel); ?>" <?php endif; ?>
        <?php if(!empty($alpineName)): ?> x-bind:name="<?php echo e($alpineName); ?>"
        <?php elseif($name): ?> name="<?php echo e($name); ?>"
        <?php elseif(!empty($wireModel)): ?> name="<?php echo e($fieldName); ?>"
        <?php endif; ?>
        style="padding: 0.6rem 0.75rem !important;"
        class="form-control hrms-flatpickr-date-input <?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?> border-danger ring-2 ring-red-500 <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>"
        placeholder="<?php echo e($placeholder); ?>"
        readonly
        autocomplete="off"
        x-bind:disabled="isViewOnly"
        x-bind:class="{ 'opacity-70 cursor-not-allowed': isViewOnly }"
        <?php if($required): ?> required <?php endif; ?>
        x-data="{
            picker: null,
            wireModel: '<?php echo e($wireModel); ?>',
            wireLive: <?php echo e($wireLiveJs); ?>,
            minDateWireModel: <?php echo \Illuminate\Support\Js::from($minDateWireModel)->toHtml() ?>,
            onChangeCallback: <?php echo e($onChange ? "'" . $onChange . "'" : 'null'); ?>,
            observer: null,
            
            init() {
                // Normalize date value function (shared across methods)
                const normalizeDate = (dateValue) => {
                    if (!dateValue) return null;
                    
                    let dateStr = null;
                    
                    // Handle Carbon objects
                    if (typeof dateValue === 'object') {
                        if (dateValue.date) {
                            dateStr = dateValue.date;
                        } else if (dateValue.toISOString) {
                            dateStr = dateValue.toISOString();
                        } else if (dateValue.toString) {
                            dateStr = dateValue.toString();
                        }
                    } else if (typeof dateValue === 'string') {
                        dateStr = dateValue;
                    }
                    
                    if (!dateStr) return null;
                    
                    // Extract date part from ISO 8601 format (YYYY-MM-DDTHH:MM:SS+00:00 or YYYY-MM-DD)
                    let match = dateStr.match(/^(\d{4})-(\d{2})-(\d{2})/);
                    if (match) {
                        const [, year, month, day] = match;
                        return `${day}-${month}-${year}`;
                    }
                    
                    // If already in d-m-Y format, return as is
                    if (dateStr.match(/^\d{1,2}-\d{1,2}-\d{4}$/)) {
                        return dateStr;
                    }
                    
                    return null;
                };
                
                // Store normalize function for later use
                this._normalizeDate = normalizeDate;
                
                // Normalize initial value immediately (before waiting for visibility)
                const normalizeInitialValue = () => {
                    // Normalize existing input value
                    if (this.$el.value) {
                        const normalized = normalizeDate(this.$el.value);
                        if (normalized && normalized !== this.$el.value) {
                            this.$el.value = normalized;
                        }
                    }
                    
                    // Get value from Livewire if input is empty or still needs normalization
                    if ((!this.$el.value || this.$el.value.match(/^\d{4}-\d{2}-\d{2}/) || this.$el.value.includes('T')) && this.$wire) {
                        let value = this.$wire.get(this.wireModel);
                        if (value) {
                            const normalized = normalizeDate(value);
                            if (normalized) {
                                this.$el.value = normalized;
                                // Update Livewire with normalized value
                                this.$wire.set(this.wireModel, normalized, this.wireLive);
                            }
                        }
                    }
                };
                
                // Normalize immediately
                normalizeInitialValue();

                this.syncMinDateFromWire = () => {
                    if (!this.minDateWireModel || !this.$wire || !this.picker) {
                        return;
                    }

                    const value = this.$wire.get(this.minDateWireModel);
                    const min = this._normalizeDate(value);
                    this.picker.set('minDate', min || null);
                };
                
                // Watch for Livewire updates to normalize dates (using proper Alpine syntax)
                if (this.$wire) {
                    // Use $watch with a function to safely access Livewire value
                    this.$watch(() => {
                        try {
                            return this.$wire.get(this.wireModel);
                        } catch (e) {
                            return undefined;
                        }
                    }, (value) => {
                        if (value === undefined || value === null || value === '') {
                            this.$el.value = '';
                            if (this.picker && typeof this.picker.clear === 'function') {
                                this.picker.clear();
                            }
                            return;
                        }

                        const normalized = normalizeDate(value);
                        if (normalized && normalized !== this.$el.value) {
                            this.$el.value = normalized;
                            // Update flatpickr if initialized
                            if (this.picker && typeof this.picker.setDate === 'function') {
                                this.picker.setDate(normalized, false);
                            }
                        }
                    });
                }

                if (this.minDateWireModel && this.$wire) {
                    this.$watch(() => {
                        try {
                            return this.$wire.get(this.minDateWireModel);
                        } catch (e) {
                            return undefined;
                        }
                    }, () => {
                        this.syncMinDateFromWire();
                    });
                }
                
                // Initialize flatpickr function
                const checkAndInit = () => {
                    // Check if element is visible (handles x-show and hidden class)
                    if (this.$el.offsetParent === null) {
                        return; // Not visible yet
                    }
                    
                    // Also check if element or any parent has 'hidden' class
                    let parent = this.$el.parentElement;
                    while (parent && parent !== document.body) {
                        if (parent.classList.contains('hidden')) {
                            return; // Parent is hidden
                        }
                        parent = parent.parentElement;
                    }
                    
                    // Check if already initialized on this element
                    if (this.picker && this.picker.input === this.$el) {
                        return;
                    }

                    // Destroy orphaned flatpickr instance after Livewire DOM updates
                    if (this.$el._flatpickr && (!this.picker || this.picker.input !== this.$el)) {
                        this.$el._flatpickr.destroy();
                        this.picker = null;
                    }
                    
                    // Check if flatpickr is loaded
                    if (typeof flatpickr === 'undefined') {
                        console.warn('Flatpickr library not loaded');
                        return;
                    }
                    
                    // Normalize value again before initializing (in case it changed)
                    normalizeInitialValue();
                    
                    // Initialize flatpickr
                    try {
                        // Build flatpickr config object
                        const flatpickrConfig = {
                            dateFormat: 'd-m-Y',
                            altInput: false,
                            allowInput: false,
                            clickOpens: true,
                            disableMobile: true,
                            enableTime: false,
                            monthSelectorType: 'dropdown',
                            <?php if($shouldSetMaxDate && $maxDate === 'today'): ?>
                            maxDate: 'today',
                            <?php elseif($shouldSetMaxDate): ?>
                            maxDate: <?php echo \Illuminate\Support\Js::from($maxDate)->toHtml() ?>,
                            <?php endif; ?>
                            <?php if($shouldSetMinDate && $minDate === 'today'): ?>
                            minDate: 'today',
                            <?php elseif($shouldSetMinDate): ?>
                            minDate: <?php echo \Illuminate\Support\Js::from($minDate)->toHtml() ?>,
                            <?php endif; ?>
                            onChange: (selectedDates, dateStr) => {
                                // Update input value
                                this.$el.value = dateStr;
                                
                                // Dispatch input event for validation
                                this.$el.dispatchEvent(new Event('input', { bubbles: true }));
                                this.$el.dispatchEvent(new Event('change', { bubbles: true }));
                                
                                // Update Livewire in deferred mode
                                if (this.$wire && this.wireModel) {
                                    this.$wire.set(this.wireModel, dateStr, this.wireLive);
                                }
                                
                                // Call custom onChange callback if provided
                                if (this.onChangeCallback && typeof window[this.onChangeCallback] === 'function') {
                                    window[this.onChangeCallback](selectedDates, dateStr);
                                }
                            },
                            // Calendar is appended to body; keep above high-z modals (see _plugins.scss .flatpickr-calendar.open)
                            onReady: (_dates, _str, instance) => {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                    instance.calendarContainer.classList.add('hrms-flatpickr-calendar');
                                }
                            },
                            onOpen: (_dates, _str, instance) => {
                                if (instance.calendarContainer) {
                                    instance.calendarContainer.style.zIndex = '99998';
                                }
                            }
                        };
                        
                        this.picker = flatpickr(this.$el, flatpickrConfig);
                        this.syncMinDateFromWire();
                    } catch (error) {
                        console.error('Error initializing flatpickr:', error);
                    }
                };

                // Setup observer for visibility changes (always set up, even if field appears visible)
                const setupObserver = () => {
                    // Check for x-show parent
                    const xShowParent = this.$el.closest('[x-show]');
                    // Check for tab-pane parent (with hidden class)
                    const tabPaneParent = this.$el.closest('.tab-pane');
                    
                    const parent = xShowParent || tabPaneParent;
                    
                    if (parent && !this.observer) {
                        this.observer = new MutationObserver(() => {
                            // Use requestAnimationFrame to ensure DOM is updated
                            requestAnimationFrame(() => {
                                // Check if element is visible and parent is not hidden
                                const isVisible = this.$el.offsetParent !== null;
                                const parentHidden = parent.classList.contains('hidden');
                                
                                if (isVisible && !parentHidden && !this.picker && !this.$el._flatpickr) {
                                    checkAndInit();
                                    if (this.picker || this.$el._flatpickr) {
                                        if (this.observer) {
                                            this.observer.disconnect();
                                            this.observer = null;
                                        }
                                    }
                                }
                            });
                        });
                        
                        this.observer.observe(parent, {
                            attributes: true,
                            attributeFilter: ['style', 'class'],
                            childList: false,
                            subtree: false
                        });
                    }
                };
                
                // Try to initialize with multiple attempts for page load scenarios
                // Wait for parent Alpine components to initialize first
                this.$nextTick(() => {
                    // Additional delay to ensure parent Alpine x-show has been evaluated
                    setTimeout(() => {
                        // First attempt
                        checkAndInit();
                        
                        // Setup observer for future visibility changes
                        setupObserver();
                        
                        // If still not initialized, keep trying
                        if (!this.picker && !this.$el._flatpickr) {
                            // Check if parent has x-show attribute
                            const parent = this.$el.closest('[x-show]');
                            if (parent) {
                                // Parent has x-show, retry more aggressively
                                const retryAttempts = [100, 300, 500];
                                retryAttempts.forEach((delay, index) => {
                                    setTimeout(() => {
                                        if (!this.picker && !this.$el._flatpickr) {
                                            checkAndInit();
                                        }
                                    }, delay);
                                });
                            } else {
                                // No x-show parent, single retry
                                requestAnimationFrame(() => {
                                    requestAnimationFrame(() => {
                                        checkAndInit();
                                    });
                                });
                            }
                        }
                    }, 50); // Initial delay to let parent Alpine initialize
                });
            },
            
            destroy() {
                // Cleanup flatpickr instance
                if (this.picker && typeof this.picker.destroy === 'function') {
                    this.picker.destroy();
                    this.picker = null;
                }
                
                // Cleanup observer
                if (this.observer) {
                    this.observer.disconnect();
                    this.observer = null;
                }
            }
        }"
        x-init="init()"
    >
    <!--[if BLOCK]><![endif]--><?php $__errorArgs = [$errorKey ?? $wireModel];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <span class="text-danger text-sm mt-1 block font-medium"><?php echo e($message); ?></span>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><!--[if ENDBLOCK]><![endif]-->

    <?php echo e($slot); ?>

</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/reusable-date-picker.blade.php ENDPATH**/ ?>