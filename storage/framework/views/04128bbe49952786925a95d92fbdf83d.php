<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames(([
    'eventName' => 'attendance-import-toast',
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
    'eventName' => 'attendance-import-toast',
]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars); ?>

<div
    x-data="{
        open: false,
        type: 'success',
        message: '',
        timer: null,
        show(detail) {
            this.type = detail?.type || 'success';
            this.message = detail?.message || '';
            if (! this.message) return;
            this.open = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.open = false; }, 5000);
        }
    }"
    x-on:<?php echo e($eventName); ?>.window="show($event.detail)"
    class="fixed top-4 end-4 z-[13000] pointer-events-none"
    aria-live="polite"
>
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        x-cloak
        class="pointer-events-auto min-w-[280px] max-w-sm rounded-lg shadow-lg px-4 py-3 flex items-center gap-3 text-white"
        :class="type === 'success' ? 'bg-success' : 'bg-danger'"
        role="status"
    >
        <i class="text-xl shrink-0" :class="type === 'success' ? 'ri-checkbox-circle-line' : 'ri-error-warning-line'"></i>
        <p class="text-sm font-medium mb-0 flex-1" x-text="message"></p>
        <button type="button" class="shrink-0 opacity-80 hover:opacity-100 text-lg leading-none" @click="open = false" aria-label="<?php echo e(__('Close')); ?>">&times;</button>
    </div>
</div>
<?php /**PATH D:\xamp\htdocs\hrms wireframes\hrms\resources\views/components/hrms/toast.blade.php ENDPATH**/ ?>