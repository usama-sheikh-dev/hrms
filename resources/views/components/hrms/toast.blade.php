@props([
    'eventName' => 'attendance-import-toast',
])

<div
    x-data="{
        open: false,
        type: 'success',
        message: '',
        timer: null,
        show(detail) {
            let type = 'success';
            let message = '';
            if (typeof detail === 'string') {
                message = detail;
            } else if (detail && typeof detail === 'object') {
                type = detail.type || detail[0]?.type || 'success';
                message = detail.message || detail[0]?.message || '';
            }
            if (! message) return;
            this.type = type === 'error' || type === 'danger' ? 'error' : 'success';
            this.message = message;
            this.open = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.open = false; }, 6000);
        }
    }"
    x-on:{{ $eventName }}.window="show($event.detail)"
    x-on:{{ $eventName }}="show($event.detail)"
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
        <button type="button" class="shrink-0 opacity-80 hover:opacity-100 text-lg leading-none" @click="open = false" aria-label="{{ __('Close') }}">&times;</button>
    </div>
</div>
