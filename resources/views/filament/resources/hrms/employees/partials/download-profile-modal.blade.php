@if($this->showProfileDownloadModal)
    <div
        class="fixed inset-0 z-[200] flex items-center justify-center bg-black/50 p-4"
        wire:keydown.escape.window="$wire.closeProfileDownloadModal()"
    >
        <div
            class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 shadow-xl"
            @click.stop
        >
            <div class="flex items-start justify-between gap-3 mb-1">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900 mb-1">{{ __('Download Profile') }}</h3>
                    <p class="text-sm text-slate-600 mb-0">{{ $this->profileDownloadEmployeeLabel }}</p>
                </div>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
                    wire:click="closeProfileDownloadModal"
                    title="{{ __('Close') }}"
                    aria-label="{{ __('Close') }}"
                >
                    <i class="ri-close-line text-xl"></i>
                </button>
            </div>

            <p class="text-sm text-slate-500 mb-4 mt-3">
                {{ __('Check the sections to be included in the profile.') }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mb-5">
                @foreach($this->profileDownloadSectionOptions() as $section)
                    @php
                        $key = $section['key'];
                        $locked = (bool) ($section['locked'] ?? false);
                    @endphp
                    <label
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
                                wire:model="profileDownloadSections"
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

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <button
                    type="button"
                    class="ti-btn ti-btn-outline-secondary btn-wave"
                    wire:click="closeProfileDownloadModal"
                >
                    {{ __('Cancel') }}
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
@endif
