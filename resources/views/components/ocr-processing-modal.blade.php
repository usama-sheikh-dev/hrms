@props([])

<div 
    x-data="{
        show: false,
        status: 'processing',
        message: 'Please wait while your uploaded documents are being verified...',
        fileStatuses: {},
        error: null,
        progress: 0,
        showProgress: false,
        canClose: false,
        init() {
            console.log('OCR Modal: Component initialized');
            
            // Listen for modal open events
            const openHandler = (e) => {
                console.log('OCR Modal: Received open event', e?.detail);
                const data = e?.detail || {};
                
                // Update all properties
                this.show = true;
                this.status = data.status || 'processing';
                this.message = data.message || 'Please wait while your uploaded documents are being verified...';
                this.fileStatuses = data.fileStatuses || {};
                this.error = data.error || null;
                this.progress = data.progress || 0;
                this.showProgress = data.showProgress || false;
                this.canClose = data.canClose || false;
                
                console.log('OCR Modal: State updated', { 
                    show: this.show, 
                    status: this.status,
                    message: this.message,
                    fileStatuses: this.fileStatuses
                });
                
                // Force DOM update
                this.$nextTick(() => {
                    console.log('OCR Modal: After nextTick', { 
                        show: this.show,
                        elementVisible: this.$el?.offsetParent !== null
                    });
                    
                    // Force show if still hidden
                    if (this.show && this.$el) {
                        this.$el.style.display = 'flex';
                        console.log('OCR Modal: Forced display to flex');
                    }
                });
            };
            
            // Add event listener immediately
            window.addEventListener('ocr-modal:open', openHandler);
            console.log('OCR Modal: Event listener added for ocr-modal:open');
            
            // Also listen for legacy event name for compatibility
            window.addEventListener('ocr-modal:show', openHandler);
            console.log('OCR Modal: Event listener added for ocr-modal:show');

            // Listen for modal update events
            window.addEventListener('ocr-modal:update', (e) => {
                const data = e?.detail || {};
                if (data.status) this.status = data.status;
                if (data.message) this.message = data.message;
                if (data.fileStatuses) this.fileStatuses = data.fileStatuses;
                if (data.error !== undefined) this.error = data.error;
                if (data.progress !== undefined) this.progress = data.progress;
                if (data.canClose !== undefined) this.canClose = data.canClose;
            });

            // Listen for modal close events
            window.addEventListener('ocr-modal:close', () => {
                this.close();
            });
        },
        close() {
            this.show = false;
            // Reset state after a short delay to allow transition
            setTimeout(() => {
                this.status = 'processing';
                this.message = 'Please wait while your uploaded documents are being verified...';
                this.fileStatuses = {};
                this.error = null;
                this.progress = 0;
                this.canClose = false;
            }, 300);
        },
        getFileName(fileName) {
            const names = {
                'ntn_certificate': 'NTN Registration Certificate',
                'principal_cnic_front': 'Principal CNIC Copy (Front)',
                'lease_agreement': 'Lease Agreement',
                'signatory_cnic_copy_front': 'Signatory CNIC Copy (Front)',
                'bank_statement': 'Bank Statement',
            };
            return names[fileName] || fileName;
        }
    }"
    x-show="show"
    x-cloak
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    class="fixed inset-0 z-[99999] flex items-center justify-center p-4"
    aria-modal="true"
    role="dialog"
    data-ocr-modal="true"
    style="display: none;"
    x-bind:style="show ? 'display: flex !important;' : 'display: none !important;'"
>
    <!-- Backdrop -->
    <div class="absolute inset-0 bg-black/60" @click="!canClose || close()"></div>

    <!-- Modal Card -->
    <div class="relative w-full max-w-lg">
        <div class="box !bg-white dark:!bg-bodybg !border-0 shadow-xl">
            <div class="box-body p-6">
                <!-- Header -->
                <div class="text-center mb-4">
                    <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">
                        Document Verification
                    </h3>
                </div>

                <!-- Loading Spinner -->
                <div class="flex justify-center mb-4" x-show="status === 'processing' || status === 'pending'">
                    <div class="relative">
                        <i class="ri-loader-4-line text-4xl text-primary animate-spin"></i>
                    </div>
                </div>

                <!-- Success Icon -->
                <div class="flex justify-center mb-4" x-show="status === 'completed'">
                    <i class="ri-checkbox-circle-line text-4xl text-success"></i>
                </div>

                <!-- Error Icon -->
                <div class="flex justify-center mb-4" x-show="status === 'failed'">
                    <i class="ri-error-warning-line text-4xl text-danger"></i>
                </div>

                <!-- Status Message -->
                <div class="text-center mb-4">
                    <p class="text-gray-700 dark:text-gray-300" x-text="message"></p>
                </div>

                <!-- File Status Details -->
                <div class="space-y-2 mb-4" x-show="fileStatuses && Object.keys(fileStatuses).length > 0">
                    <template x-for="(fileStatus, fileName) in fileStatuses" :key="fileName">
                        <div class="flex items-center gap-2 text-sm p-2 rounded" 
                             :class="{
                                 'bg-warning/10 text-warning': fileStatus.status === 'processing' || fileStatus.status === 'pending',
                                 'bg-success/10 text-success': fileStatus.status === 'completed',
                                 'bg-danger/10 text-danger': fileStatus.status === 'failed'
                             }">
                            <template x-if="fileStatus.status === 'processing' || fileStatus.status === 'pending'">
                                <i class="ri-loader-4-line animate-spin"></i>
                            </template>
                            <template x-if="fileStatus.status === 'completed'">
                                <i class="ri-checkbox-circle-line"></i>
                            </template>
                            <template x-if="fileStatus.status === 'failed'">
                                <i class="ri-error-warning-line"></i>
                            </template>
                            <span class="font-medium" x-text="getFileName(fileName)"></span>
                            <span class="text-xs" x-text="fileStatus.message"></span>
                        </div>
                    </template>
                </div>

                <!-- Error Details -->
                <div class="bg-danger/10 border border-danger/20 rounded p-3 mb-4" x-show="error">
                    <p class="text-sm text-danger" x-text="error"></p>
                </div>

                <!-- Progress Bar (Optional) -->
                <div class="mb-4" x-show="showProgress && (status === 'processing' || status === 'pending')">
                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                        <div 
                            class="bg-primary h-2 rounded-full transition-all duration-300"
                            :style="'width: ' + progress + '%'"
                        ></div>
                    </div>
                </div>

                <!-- Close Button (only when processing is complete or failed) -->
                <div class="flex justify-center gap-2" x-show="canClose">
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary"
                        @click="close()"
                    >
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
