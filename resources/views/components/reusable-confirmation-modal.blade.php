@props([
    // Optional: provide defaults, but typically opened via window event.
    'defaultTitle' => 'Confirm',
    'defaultMessage' => 'Are you sure?',
])

<div x-data="window.__reusableConfirmationModal()" x-init="init()" x-cloak>
    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
        aria-modal="true"
        role="dialog"
    >
        <div class="absolute inset-0 bg-black/60"></div>

        <div class="relative w-full max-w-md">
            <div class="box !bg-white dark:!bg-bodybg !border-0">
                <div class="alert custom-alert1 !bg-white dark:!bg-bodybg"
                     :class="'alert-' + (variant || 'primary')"
                >
                    <button type="button"
                            class="btn-close ms-auto"
                            :class="{ 'opacity-50 pointer-events-none': processing }"
                            aria-label="Close"
                            @click="if (!processing) decline()"
                            :disabled="processing"
                            :aria-disabled="processing ? 'true' : 'false'"
                            :tabindex="processing ? -1 : 0">
                        <i class="bi bi-x"></i>
                    </button>

                    <div class="text-center px-[3rem] pb-0">
                        <svg class="custom-alert-icon inline-flex"
                             :class="(variant === 'danger') ? 'fill-danger' : 'fill-primary'"
                             xmlns="http://www.w3.org/2000/svg"
                             height="1.5rem"
                             viewBox="0 0 24 24"
                             width="1.5rem"
                             fill="#000000"
                        >
                            <path d="M0 0h24v24H0z" fill="none" />
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-6h2v6zm0-8h-2V7h2v2z" />
                        </svg>

                        <h5 class="text-[1.25rem] !font-medium" x-text="title || @js($defaultTitle)"></h5>
                        <p class="" x-text="message || @js($defaultMessage)"></p>

                        <div class="">
                            <button
                                type="button"
                                class="ti-btn !py-1 !px-2 !text-[0.75rem] !font-medium ti-btn-outline-primary m-1 inline-flex items-center"
                                :class="{ 'opacity-50 pointer-events-none': processing }"
                                @click="if (!processing) decline()"
                                :disabled="processing"
                                :aria-disabled="processing ? 'true' : 'false'"
                                :tabindex="processing ? -1 : 0"
                            >
                                <i class="me-1" :class="cancelIcon || 'ri-close-line'"></i>
                                <span x-text="cancelText || 'Cancel'"></span>
                            </button>
                            <button
                                type="button"
                                class="ti-btn !py-1 !px-2 !text-[0.75rem] !font-medium m-1 inline-flex items-center text-white"
                                :class="(variant === 'danger') ? 'bg-danger' : 'bg-primary'"
                                @click="accept()"
                                :disabled="processing"
                                :aria-disabled="processing ? 'true' : 'false'"
                            >
                                <span x-show="!processing" class="inline-flex items-center">
                                    <i class="me-1" :class="acceptIcon || ((variant === 'danger') ? 'ri-delete-bin-line' : 'ri-check-line')"></i>
                                    <span x-text="acceptText || 'Confirm'"></span>
                                </span>
                                <span x-show="processing" x-cloak class="inline-flex items-center gap-1.5">
                                    <i class="ri-loader-4-line animate-spin" aria-hidden="true"></i>
                                    <span x-text="(variant === 'danger') ? 'Removing...' : 'Processing...'"></span>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__reusableConfirmationModal = function () {
        return {
            open: false,
            id: null,
            title: null,
            message: null,
            acceptText: null,
            cancelText: null,
            acceptIcon: null,
            cancelIcon: null,
            variant: 'primary', // primary|danger|warning|secondary
            processing: false,
            pendingRequests: 0,

            init() {
                window.addEventListener('confirmation-modal:open', (e) => {
                    const d = e?.detail || {};
                    this.id = d.id || ('confirm-' + Date.now());
                    this.title = d.title || null;
                    this.message = d.message || null;
                    this.acceptText = d.acceptText || null;
                    this.cancelText = d.cancelText || null;
                    this.acceptIcon = d.acceptIcon || null;
                    this.cancelIcon = d.cancelIcon || null;
                    this.variant = d.variant || 'primary';
                    this.processing = false;
                    this.open = true;
                });

                // Optional manual close trigger when callers explicitly dispatch it.
                window.addEventListener('confirmation-modal:done', (e) => {
                    if (e?.detail?.id && e.detail.id !== this.id) return;
                    this.processing = false;
                    this.open = false;
                });

                // Global Livewire request tracking: keep modal open until backend responds.
                if (window.Livewire && typeof window.Livewire.hook === 'function') {
                    window.Livewire.hook('request', ({ succeed, fail }) => {
                        this.pendingRequests++;

                        const finish = () => {
                            this.pendingRequests = Math.max(0, this.pendingRequests - 1);
                            if (this.processing && this.pendingRequests === 0) {
                                this.processing = false;
                                this.open = false;
                            }
                        };

                        succeed(() => finish());
                        fail(() => finish());
                    });
                }
            },

            accept() {
                const id = this.id;
                this.processing = true;
                window.dispatchEvent(new CustomEvent('confirmation-modal:result', { detail: { id, accepted: true } }));
            },

            decline() {
                if (this.processing) return;
                const id = this.id;
                this.open = false;
                window.dispatchEvent(new CustomEvent('confirmation-modal:result', { detail: { id, accepted: false } }));
            },
        };
    };
</script>
