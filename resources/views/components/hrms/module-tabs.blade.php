@props([
    'tabs' => [],
    'active' => '',
    'ariaLabel' => null,
    'wireMethod' => 'setActiveTab',
])

{{-- Compact tab nav — matches registration_sys Visit / Applications tab bar --}}
<div class="grid grid-cols-12 gap-2 mb-1">
    <div class="col-span-12">
        <div class="box mb-3">
            <div class="box-body py-2">
                <nav
                    aria-label="{{ $ariaLabel ?? __('Sections') }}"
                    {{ $attributes->class([
                        'hrms-module-tabs-nav flex flex-wrap items-center gap-x-2 gap-y-2 sm:gap-x-6 rtl:space-x-reverse --prevent-on-load-init',
                    ]) }}
                    role="tablist"
                >
                    @foreach ($tabs as $tab)
                        @php
                            $tabId = (string) ($tab['id'] ?? '');
                            $isActive = $active === $tabId;
                        @endphp
                        <button
                            type="button"
                            wire:click="{{ $wireMethod }}('{{ $tabId }}')"
                            wire:loading.attr="disabled"
                            wire:target="{{ $wireMethod }}"
                            @class([
                                'py-2 px-1 inline-flex items-center gap-1 text-sm whitespace-nowrap border-b-[3px] transition-colors',
                                'border-primary text-primary font-semibold' => $isActive,
                                'border-transparent text-defaulttextcolor dark:text-[#8c9097] dark:text-white/50 hover:text-primary' => ! $isActive,
                            ])
                            role="tab"
                            aria-selected="{{ $isActive ? 'true' : 'false' }}"
                        >
                            @if (! empty($tab['icon']))
                                <i class="{{ $tab['icon'] }} me-1" aria-hidden="true"></i>
                            @endif
                            {{ $tab['label'] ?? $tabId }}
                        </button>
                    @endforeach
                </nav>
            </div>
        </div>
    </div>
</div>
