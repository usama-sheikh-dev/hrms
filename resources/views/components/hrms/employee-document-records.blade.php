@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-slate-50/50 p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $documents = $employee->relationLoaded('documents')
        ? $employee->documents
        : $employee->documents()->get();
@endphp

@if($documents->isNotEmpty())
    <div class="{{ $stackClass }}">
        @foreach($documents as $doc)
            @php
                $canPreview = filled($doc->filePath);
            @endphp
            <div class="{{ $cardClass }}" wire:key="view-document-{{ $doc->getKey() }}">
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Document type')" :value="$doc->documentType" />
                    <x-hrms.detail-field :label="__('File name')" :value="$doc->fileName" />
                    <x-hrms.detail-field :label="__('Uploaded')" :value="$doc->createdAt?->format('d-m-Y')" />
                </dl>
                @if($canPreview)
                    <div class="mt-3 flex items-center gap-2 flex-wrap">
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
        @endforeach
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No documents recorded yet.') }}</p>
@endif
