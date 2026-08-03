@props([
    'title',
    'open' => false,
    'count' => null,
    'countLabel' => null,
    'manageAction' => null,
    'compact' => true,
    'icon' => null,
    'index' => null,
    /** numbered = View-style accordion (index + subtitle + Click to expand) */
    'variant' => 'default',
])

@php
    $sectionId = 'hrms-collapse-'.uniqid();
    $isNumbered = $variant === 'numbered' || $index !== null;
    $subtitle = $countLabel;
    if ($subtitle === null && $count !== null) {
        $subtitle = $count === 1
            ? __('1 record')
            : __(':count records', ['count' => $count]);
    }
@endphp

<div
    class="col-span-12 hrms-emp-panel-wrap"
    x-data="{ open: @js((bool) $open) }"
    wire:key="{{ $sectionId }}"
>
    <div
        @class([
            'hrms-emp-panel',
            'hrms-emp-panel--numbered' => $isNumbered,
        ])
        :class="{ 'hrms-emp-panel--open': open }"
    >
        <div class="hrms-emp-panel__header">
            <button
                type="button"
                class="hrms-emp-panel__toggle"
                @click="open = ! open"
                :aria-expanded="open.toString()"
            >
                @if($isNumbered && $index !== null)
                    <span class="hrms-emp-panel__index" aria-hidden="true">{{ $index }}</span>
                    <span class="hrms-emp-panel__text">
                        <span class="hrms-emp-panel__title">{{ $index }}. {{ $title }}</span>
                        @if(filled($subtitle))
                            <span class="hrms-emp-panel__subtitle">{{ $subtitle }}</span>
                        @endif
                    </span>
                    <span class="hrms-emp-panel__expand ms-auto">
                        <span class="hrms-emp-panel__expand-label" x-text="open ? @js(__('Click to collapse')) : @js(__('Click to expand'))"></span>
                        <i class="ri-arrow-down-s-line hrms-emp-panel__chevron-icon" :class="{ 'rotate-180': open }" aria-hidden="true"></i>
                    </span>
                @else
                    @if(filled($icon))
                        <span class="hrms-emp-panel__icon" aria-hidden="true">
                            <i class="{{ $icon }}"></i>
                        </span>
                    @endif
                    <span class="hrms-emp-panel__title">{{ $title }}</span>
                    @if($count !== null)
                        <span class="hrms-emp-panel__count">{{ $count }}</span>
                    @endif
                    <span class="hrms-emp-panel__chevron ms-auto" aria-hidden="true">
                        <i class="ri-arrow-down-s-line" :class="{ 'rotate-180': open }"></i>
                    </span>
                @endif
            </button>

            @if(filled($manageAction))
                <button
                    type="button"
                    class="ti-btn ti-btn-xs ti-btn-outline-primary !border-primary/30 btn-wave hrms-emp-panel__manage"
                    wire:click="{{ $manageAction }}"
                >
                    <i class="ri-edit-line me-1"></i>{{ __('Manage') }}
                </button>
            @endif
        </div>

        <div class="hrms-emp-panel__body" x-show="open" x-cloak>
            {{ $slot }}
        </div>
    </div>
</div>
