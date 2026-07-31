@php
    use App\Services\Nvqf\NvqfSystemSwitcherService;

    $targets = app(NvqfSystemSwitcherService::class)->switchTargetsFor(auth()->user());
    $toggleId = 'nvqfSystemSwitcherToggle';
@endphp

@if ($targets->isNotEmpty())
    <div class="nvqf-system-switcher-dropdown nvqf-header-dropdown-wrap relative">
        <button type="button"
            id="{{ $toggleId }}"
            class="nvqf-header-dropdown-toggle nvqf-system-switcher-toggle ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1"
            aria-haspopup="menu"
            aria-expanded="false"
            aria-controls="nvqfSystemSwitcherMenu"
            aria-label="{{ __('Switch NVQF system') }}">
            <i class="ri-arrow-left-right-line align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
            <span>{{ __('Switch System') }}</span>
            <i class="ri-arrow-down-s-line align-middle text-[0.9375rem] leading-none opacity-70" aria-hidden="true"></i>
        </button>
        <ul id="nvqfSystemSwitcherMenu"
            class="nvqf-header-dropdown-menu nvqf-system-switcher-menu m-0 hidden list-none"
            role="menu"
            aria-labelledby="{{ $toggleId }}">
            <li class="nvqf-header-dropdown-section" role="none">{{ __('Switch to') }}</li>
            @foreach ($targets as $target)
                <li role="none">
                    <a href="{{ $target->url }}"
                        class="nvqf-header-dropdown-option"
                        role="menuitem"
                        aria-label="{{ $target->name }}">
                        <i class="ri-external-link-line nvqf-header-dropdown-option__icon" aria-hidden="true"></i>
                        <span class="nvqf-header-dropdown-option__label">{{ $target->name }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
