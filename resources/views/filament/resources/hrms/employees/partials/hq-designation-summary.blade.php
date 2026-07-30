@php
    $label = filled($label ?? null) ? (string) $label : null;
    $postLabel = filled($postLabel ?? null) ? (string) $postLabel : null;
    $designationPrimary = filled($postLabel);
@endphp

<div class="hrms-hq-designation-summary col-span-full">
    <label class="block text-sm font-medium text-slate-700 mb-1.5">
        {{ $designationPrimary ? __('Designation (post being added)') : __('Role mapping') }}
    </label>
    <div class="hrms-hq-designation-summary__box rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
        @if($designationPrimary)
            <p class="mb-0 text-base font-semibold text-slate-900">{{ $postLabel }}</p>
            @if(filled($label) && $label !== $postLabel)
                <p class="mb-0 mt-1 text-sm text-slate-600">{{ $label }}</p>
            @endif
        @elseif(filled($label))
            <p class="mb-0 text-base font-semibold text-slate-900">{{ $label }}</p>
        @else
            <p class="mb-0 text-sm text-slate-500">{{ __('Complete the organogram steps above to resolve the designation.') }}</p>
        @endif
    </div>
</div>
