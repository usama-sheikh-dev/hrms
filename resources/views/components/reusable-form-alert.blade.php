{{-- 
    Reusable inline form alert component
    Usage: Place inside Alpine.js x-data scope with alertMessage, alertType, alertTitle properties
    
    Example:
    <x-reusable-form-alert />
    
    In Alpine data:
    alertMessage: null,
    alertType: 'success',
    alertTitle: null,
--}}

<div 
    x-show="alertMessage !== null"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 transform translate-y-[-10px]"
    x-transition:enter-end="opacity-100 transform translate-y-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="alert alert-dismissible fade show flex items-center mb-4"
    :class="'alert-' + (alertType || 'success')"
    role="alert"
    x-init="if (alertMessage) { setTimeout(() => { alertMessage = null; }, 5000); }"
>
    <div class="flex-1">
        <template x-if="alertTitle">
            <strong class="me-2" x-text="alertTitle"></strong>
        </template>
        <span x-text="alertMessage"></span>
    </div>
    <button 
        type="button" 
        class="btn-close" 
        @click="alertMessage = null"
        aria-label="Close"
    >
        <i class="ri-close-line"></i>
    </button>
</div>
