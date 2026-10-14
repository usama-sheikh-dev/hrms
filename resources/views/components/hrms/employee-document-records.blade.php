@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-white p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $documents = $employee->relationLoaded('documents')
        ? $employee->documents
        : $employee->documents()->orderByDesc('createdAt')->orderByDesc('id')->get();
@endphp

@if($documents->isNotEmpty())
    {{-- Nested ad-accordion panels; children stay closed until the user expands one (same as Training). --}}
    <div
        class="{{ $stackClass }} hrms-documents-view-accordion"
        x-data="{
            openKey: '',
            toggle(key) {
                this.openKey = this.openKey === key ? '' : key;
            },
            isOpen(key) {
                return this.openKey === key;
            },
        }"
    >
        <div class="ad-accordion space-y-2">
            @foreach($documents as $doc)
                @php
                    $key = (string) $doc->getKey();
                    $index = $loop->iteration;
                    $docType = trim((string) ($doc->documentType ?? ''));
                    $fileName = trim((string) ($doc->fileName ?? ''));
                    $uploaded = $doc->createdAt?->format('d-m-Y');
                    $headerTitle = $docType !== ''
                        ? __('Document :n — :title', ['n' => $index, 'title' => $docType])
                        : __('Document :n', ['n' => $index]);
                    $canPreview = filled($doc->filePath);
                @endphp
                <div
                    wire:key="view-document-{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if($fileName !== '')
                                    {{ $fileName }}
                                @else
                                    {{ __('Expand to view') }}
                                @endif
                                @if(filled($uploaded))
                                    · {{ $uploaded }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4 space-y-3">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Document type')" :value="$doc->documentType" />
                                <x-hrms.detail-field :label="__('File name')" :value="$doc->fileName" />
                                <x-hrms.detail-field :label="__('Uploaded')" :value="$uploaded" />
                            </dl>
                            @if($canPreview)
                                <div class="flex items-center gap-2 flex-wrap pt-1">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js($doc->fileName), @js($doc->filePath))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No documents recorded yet.') }}</p>
@endif
