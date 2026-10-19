@props([
    'wrapperClass' => 'mt-6 flex flex-col gap-2',
    'showWhen' => '',
    'labelsExpr' => '',
    'missingLabels' => [],
])

@php
    $missingLineClass = 'self-stretch w-full min-w-0 max-w-full text-xs text-textmuted dark:text-white/50 text-start sm:text-end leading-relaxed whitespace-normal break-words [overflow-wrap:anywhere]';
@endphp

<div class="{{ $wrapperClass }} w-full min-w-0 max-w-full">
    @if($showWhen !== '' && $labelsExpr !== '')
        {{-- x-show (not x-if) so the full Missing: label list stays mounted and updates cleanly --}}
        <div
            class="{{ $missingLineClass }}"
            x-cloak
            x-show="( {!! $showWhen !!} ) && String(( {!! $labelsExpr !!} ) ?? '').trim().length > 0"
        >
            <span class="font-medium">Missing:</span>
            <span x-text="{!! $labelsExpr !!}"></span>
        </div>
    @elseif(count($missingLabels) > 0)
        <div class="{{ $missingLineClass }}">
            <span class="font-medium">Missing:</span>
            {{ implode(', ', $missingLabels) }}
        </div>
    @endif

    <div class="flex w-full min-w-0 max-w-full flex-wrap justify-end gap-2 self-stretch">
        {{ $slot }}
    </div>
</div>
