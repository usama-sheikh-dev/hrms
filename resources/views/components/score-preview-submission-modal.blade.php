@props([])

<div x-data="window.__scorePreviewSubmissionModal()" x-init="init()" x-cloak>
    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-[99999] flex items-start justify-center p-4"
        aria-modal="true"
        role="dialog"
        @click.self="close()"
    >
        <div class="absolute inset-0 bg-black/50" @click="close()"></div>

        <div class="relative w-full max-w-4xl mt-6">
            <div class="box !bg-white dark:!bg-bodybg !border-0 flex flex-col max-h-[calc(100vh-3rem)] overflow-hidden">
                <div class="box-header bg-primary/5 dark:bg-primary/10 shrink-0 sticky top-0 z-10">
                    <div class="box-title text-primary dark:text-primary flex items-center justify-between w-full">
                        <div class="flex items-center gap-2">
                            <i class="ri-bar-chart-line text-xl"></i>
                            <span>Review Your Score Before Submission</span>
                        </div>
                        <button type="button" class="btn-close" aria-label="Close" @click="close()">
                            <i class="bi bi-x text-lg"></i>
                        </button>
                    </div>
                </div>
                <div class="box-body flex-1 overflow-y-auto min-h-0">
                    <template x-if="loading">
                        <div class="text-center py-8">
                            <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary"></div>
                            <p class="mt-2 text-sm text-textmuted">Loading score preview...</p>
                        </div>
                    </template>

                    <template x-if="!loading && previewData && previewData.success">
                        <div>
                            <!-- Header Summary -->
                            <div class="grid grid-cols-12 gap-4 mb-6">
                                <div class="col-span-12 md:col-span-4">
                                    <div class="text-sm text-textmuted">Auto Obtained</div>
                                    <div class="text-3xl font-bold text-primary" x-text="previewData.autoObtainedMarks || 0"></div>
                                </div>
                                <div class="col-span-12 md:col-span-4">
                                    <div class="text-sm text-textmuted">Auto Possible</div>
                                    <div class="text-3xl font-bold text-textmuted" x-text="previewData.autoPossibleMarks || 0"></div>
                                </div>
                                <div class="col-span-12 md:col-span-4">
                                    <div class="text-sm text-textmuted">Progress</div>
                                    <div class="flex items-center gap-2 mt-2">
                                        <div class="flex-1 bg-light dark:bg-bodybg rounded-full h-3">
                                            <div 
                                                class="bg-primary h-3 rounded-full transition-all" 
                                                :style="'width: ' + (previewData.autoPossibleMarks > 0 ? Math.round((previewData.autoObtainedMarks / previewData.autoPossibleMarks) * 100) : 0) + '%'"
                                            ></div>
                                        </div>
                                        <span class="text-sm font-semibold" x-text="(previewData.autoPossibleMarks > 0 ? Math.round((previewData.autoObtainedMarks / previewData.autoPossibleMarks) * 100) : 0) + '%'"></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Notice -->
                            <div class="alert alert-info mb-4">
                                <i class="ri-information-line me-2"></i>
                                <span class="text-sm">
                                    These are provisional system marks based on your submitted data. Final evaluation may include visit-based assessment.
                                </span>
                            </div>

                            <!-- Criteria Breakdown with Go to Step buttons -->
                            <template x-if="previewData.computedCriteria && previewData.computedCriteria.length > 0">
                                <div class="mb-6">
                                    <h6 class="font-semibold mb-3 text-lg">
                                        <i class="ri-file-list-line me-2"></i>Breakdown by Criterion
                                    </h6>
                                    <div class="space-y-2 max-h-96 overflow-y-auto">
                                        <template x-for="(criterion, index) in previewData.computedCriteria" :key="'criterion-' + index">
                                            <div class="flex items-center justify-between p-3 bg-light dark:bg-bodybg rounded-md border border-defaultborder dark:border-defaultborder/10">
                                                <div class="flex-1">
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <span class="font-semibold text-sm" x-text="criterion.code || ''"></span>
                                                        <span class="text-sm text-textmuted" x-text="criterion.title || ''"></span>
                                                    </div>
                                                    <template x-if="criterion.reason">
                                                        <div class="text-xs text-textmuted mt-1" x-text="criterion.reason"></div>
                                                    </template>
                                                </div>
                                                <div class="flex items-center gap-3 ml-4">
                                                    <div class="text-right">
                                                        <div class="text-xs text-textmuted">Score</div>
                                                        <div class="font-semibold" 
                                                             :class="(criterion.scoreAwarded || 0) >= (criterion.maxMarks || 0) * 0.8 ? 'text-success' : ((criterion.scoreAwarded || 0) >= (criterion.maxMarks || 0) * 0.5 ? 'text-warning' : 'text-danger')"
                                                             x-text="(criterion.scoreAwarded || 0) + ' / ' + (criterion.maxMarks || 0)">
                                                        </div>
                                                    </div>
                                                    <template x-if="getStepKeyForCriterion(criterion.code)">
                                                        <button 
                                                            type="button"
                                                            class="ti-btn ti-btn-sm ti-btn-primary btn-wave"
                                                            @click="goToStep(getStepKeyForCriterion(criterion.code))"
                                                        >
                                                            <i class="ri-arrow-right-line me-1"></i>Go to Step
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            <!-- Empty state -->
                            <template x-if="!previewData.computedCriteria || previewData.computedCriteria.length === 0">
                                <div class="text-center py-4 text-textmuted">
                                    <i class="ri-information-line text-2xl mb-2"></i>
                                    <p>No computed criteria found. Please ensure all required steps are completed.</p>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Error state -->
                    <template x-if="!loading && (!previewData || !previewData.success)">
                        <div class="text-center py-8">
                            <div class="alert alert-danger">
                                <i class="ri-error-warning-line me-2"></i>
                                <span x-text="previewData?.message || 'Failed to load score preview. Please try again.'"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="box-footer flex justify-end gap-2 shrink-0 sticky bottom-0 z-10 !bg-white dark:!bg-bodybg border-t border-defaultborder dark:border-defaultborder/10">
                    <button
                        type="button"
                        class="ti-btn ti-btn-secondary btn-wave"
                        @click="close()"
                    >
                        <i class="ri-close-line me-1"></i>Close
                    </button>
                    <template x-if="!loading && previewData && previewData.success">
                        <button
                            type="button"
                            class="ti-btn ti-btn-primary btn-wave"
                            @click="proceedWithSubmission()"
                        >
                            <i class="ri-check-line me-1"></i>Proceed & Submit
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.__scorePreviewSubmissionModal = function () {
        return {
            open: false,
            loading: false,
            previewData: null,
            id: null,
            redirectUrl: null,

            /**
             * Map criterion codes (B.1, B.2, etc.) to step keys
             */
            getStepKeyForCriterion(criterionCode) {
                if (!criterionCode) return null;
                
                const mapping = {
                    'B.1': 'lease_agreement',
                    'B.2': 'classrooms_details',
                    'B.3': 'labs_workshop_details',
                    'B.4': 'principal_institute_details',
                    'B.5': 'administrative_staff',
                    'B.6': 'health_safety',
                    'B.7': 'cctv_system',
                    'B.8': 'biometric_attendance_system',
                    'B.9': 'bank_account_financial_details',
                    'B.10': 'pwd_accessibility_general_facility',
                    'B.11': 'pwd_accessibility_general_facility', // Same step as B.10
                };

                return mapping[criterionCode] || null;
            },

            /**
             * Navigate to a specific step
             */
            goToStep(stepKey) {
                if (!stepKey) return;
                this.close();
                // Use the same setStep pattern from the main stepper
                if (window.dispatchEvent) {
                    window.dispatchEvent(new CustomEvent('step-changed', { detail: { step: stepKey } }));
                }
            },

            /**
             * Load score preview data via AJAX
             */
            async loadPreview() {
                this.loading = true;
                this.previewData = null;

                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const res = await fetch(@js(route('admin.institute-registration.score-preview')), {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {}),
                        },
                    });

                    if (res.ok) {
                        const data = await res.json();
                        this.previewData = data;
                    } else {
                        const errorData = await res.json().catch(() => ({}));
                        this.previewData = {
                            success: false,
                            message: errorData?.message || 'Failed to load score preview. Please try again.',
                        };
                    }
                } catch (fetchError) {
                    console.error('Fetch error:', fetchError);
                    this.previewData = {
                        success: false,
                        message: 'Network error. Please check your connection and try again.',
                    };
                } finally {
                    this.loading = false;
                }
            },

            /**
             * Proceed with actual submission
             */
            proceedWithSubmission() {
                const id = this.id;
                const redirectUrl = this.redirectUrl;
                this.open = false;

                // If redirectUrl is provided, redirect immediately on Proceed
                if (typeof redirectUrl === 'string' && redirectUrl.length > 0) {
                    window.location.href = redirectUrl;
                    return;
                }

                window.dispatchEvent(new CustomEvent('score-preview-submission-modal:result', { detail: { id, accepted: true } }));
            },

            /**
             * Close modal
             */
            close() {
                const id = this.id;
                this.open = false;
                this.previewData = null;
                this.id = null;
                this.redirectUrl = null;
                window.dispatchEvent(new CustomEvent('score-preview-submission-modal:result', { detail: { id, accepted: false } }));
            },

            init() {
                window.addEventListener('score-preview-submission-modal:open', async (e) => {
                    const detail = e?.detail || {};
                    this.id = detail.id || ('score-preview-' + Date.now());
                    this.redirectUrl = (typeof detail.redirectUrl === 'string' && detail.redirectUrl.length > 0)
                        ? detail.redirectUrl
                        : null;
                    this.open = true;
                    await this.loadPreview();
                });
            },
        };
    };
</script>
