@if($this->showProfileDownloadModal)
    {{-- Same shell as More-actions: box-header / box-body / box-footer; Cancel only (no backdrop / header X). --}}
    <div
        x-data="{
            visible: true,
            closeNow() {
                this.visible = false;
                window.dispatchEvent(new CustomEvent('hrms-download-profile-modal-closing'));
                this.$wire.closeProfileDownloadModal();
            },
        }"
        x-show="visible"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-[200] overflow-y-auto overscroll-contain bg-black/60"
        data-employee-action-modal
        role="dialog"
        aria-modal="true"
        aria-labelledby="hrms-download-profile-title"
    >
        <div class="flex min-h-full items-start justify-center p-3 sm:items-center sm:p-4">
            <div
                class="relative z-10 my-3 sm:my-0 w-full max-w-2xl box flex flex-col overflow-hidden !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20 max-h-[min(90dvh,720px)]"
            >
                <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
                    <div class="min-w-0">
                        <h5 class="box-title mb-0" id="hrms-download-profile-title">{{ __('Download Profile') }}</h5>
                        <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->profileDownloadEmployeeLabel }}</p>
                    </div>
                </div>

                <div class="box-body flex-1 min-h-0 overflow-y-auto overscroll-contain space-y-4">
                    @php
                        $optionalTotal = count(\App\Support\HrmsEmployeeProfilePdfSections::optionalKeys());
                        $optionalSelectedCount = $this->profileDownloadOptionalSelectedCount();
                        $allOptionalSelected = $this->profileDownloadOptionalSectionsFullySelected();
                        $partialOptionalSelected = $this->profileDownloadOptionalSectionsPartiallySelected();
                        $toggleAllTarget = 'toggleAllProfileDownloadSections';
                    @endphp

                    <p class="text-sm text-slate-500 mb-0">
                        {{ __('Check the sections to be included in the profile.') }}
                    </p>

                    @if ($optionalTotal > 0)
                        <label
                            class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-sm text-slate-700 cursor-pointer select-none hover:border-slate-300"
                            wire:key="profile-download-select-all-{{ $optionalSelectedCount }}-{{ $optionalTotal }}"
                            wire:loading.class="opacity-60 pointer-events-none"
                            wire:target="{{ $toggleAllTarget }},profileDownloadSections"
                        >
                            <input
                                type="checkbox"
                                class="rounded border-slate-300 text-primary focus:ring-primary"
                                @checked($allOptionalSelected)
                                x-data
                                x-init="$el.indeterminate = @js($partialOptionalSelected)"
                                wire:click.prevent="toggleAllProfileDownloadSections"
                                wire:loading.delay.none.attr="disabled"
                                wire:target="{{ $toggleAllTarget }},profileDownloadSections"
                            >
                            <span class="leading-snug font-medium">{{ __('Select all') }}</span>
                            <span
                                class="text-xs text-slate-400"
                                wire:loading.delay.none
                                wire:target="{{ $toggleAllTarget }}"
                            >{{ __('Updating…') }}</span>
                        </label>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        @foreach($this->profileDownloadSectionOptions() as $section)
                            @php
                                $key = $section['key'];
                                $locked = (bool) ($section['locked'] ?? false);
                            @endphp
                            <label
                                wire:key="profile-download-section-{{ $key }}"
                                @class([
                                    'flex items-start gap-3 rounded-xl border p-3 transition-colors',
                                    'border-primary/40 bg-primary/5 cursor-not-allowed opacity-90' => $locked,
                                    'border-slate-200 bg-white hover:border-primary/40 has-[:checked]:border-primary/40 has-[:checked]:bg-primary/5 cursor-pointer' => ! $locked,
                                ])
                            >
                                <input
                                    type="checkbox"
                                    class="mt-0.5 rounded border-slate-300 text-primary focus:ring-primary disabled:opacity-100"
                                    value="{{ $key }}"
                                    @if($locked)
                                        checked
                                        disabled
                                    @else
                                        wire:model.live="profileDownloadSections"
                                    @endif
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-900">{{ $section['label'] }}</span>
                                    @if($locked)
                                        <span class="block text-xs text-slate-500 mt-0.5">{{ __('Always included') }}</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg">
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        x-on:click="closeNow()"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center"
                        wire:click="downloadEmployeeProfile"
                        wire:loading.attr="disabled"
                        wire:target="downloadEmployeeProfile"
                        @if($this->isExporting) disabled @endif
                    >
                        <i class="ri-download-2-line me-1" wire:loading.remove wire:target="downloadEmployeeProfile"></i>
                        <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="downloadEmployeeProfile"></i>
                        <span wire:loading.remove wire:target="downloadEmployeeProfile">{{ __('Download') }}</span>
                        <span wire:loading wire:target="downloadEmployeeProfile">{{ __('Preparing…') }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
