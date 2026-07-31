@props([
    'label' => '',
    'required' => false,
    'colSpan' => 'col-span-12',
    // Kept for backward compatibility (not used in the flex layout).
    'labelCols' => 'sm:col-span-4',
    'fieldCols' => 'sm:col-span-8',
    // Default: label on top, field below (theme-like).
    // Set inline=true for side-by-side label+field.
    'inline' => false,
    // Label width on sm+ screens to keep all inputs aligned (prevents "messy" varying label lengths).
    // Override per-field if needed.
    'labelWidthClass' => 'sm:w-56',
    // Field width on sm+ screens. Default follows theme: take full available width in the grid column.
    'fieldWidthClass' => 'sm:flex-1',
])

@php
    $fieldWrapperClass = trim((string) ($colSpan ?? '')) !== ''
        ? trim((string) $colSpan)
        : 'block w-full min-w-0';
@endphp

<div class="{{ $fieldWrapperClass }}">
    @if ($inline)
        {{-- Mobile: stack. Desktop: fixed label width + flex field, so all inputs align. --}}
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <label class="ti-form-label mb-0 {{ $labelWidthClass }} sm:shrink-0 whitespace-nowrap">
                {{ $label }}
                @if ($required)
                    <span class="text-danger">*</span>
                @endif
            </label>
            <div class="w-full {{ $fieldWidthClass }}">
                {{ $slot }}
            </div>
        </div>
    @else
        <label class="ti-form-label">
            {{ $label }}
            @if ($required)
                <span class="text-danger">*</span>
            @endif
        </label>
        <div>
            {{ $slot }}
        </div>
    @endif
</div>


