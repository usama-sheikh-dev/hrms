{{-- Text size control for NVQF / registration dashboards (requires #nvqf-dashboard-root + nvqf-text-size-control.js) --}}
<div class="nvqf-text-size-control nvqf-header-dropdown-wrap relative">
    <button type="button"
        id="nvqf-text-size-trigger"
        class="nvqf-header-dropdown-toggle ti-btn ti-btn-sm ti-btn-outline-primary btn-wave waves-effect waves-light !my-0 whitespace-nowrap transition-colors bg-white dark:bg-bodybg inline-flex items-center gap-1"
        aria-haspopup="menu"
        aria-expanded="false"
        aria-controls="nvqf-text-size-dropdown"
        aria-label="{{ __('Adjust text size') }}"
        title="{{ __('Text size') }}">
        <i class="ri-font-size align-middle text-[0.9375rem] leading-none" aria-hidden="true"></i>
        <span class="hidden sm:inline">{{ __('Text size') }}</span>
        <i class="ri-arrow-down-s-line align-middle text-[0.9375rem] leading-none opacity-70" aria-hidden="true"></i>
    </button>
    <ul id="nvqf-text-size-dropdown"
        class="nvqf-header-dropdown-menu m-0 hidden list-none"
        role="menu"
        aria-labelledby="nvqf-text-size-trigger">
        <li class="nvqf-header-dropdown-section" role="none">{{ __('Display size') }}</li>
        <li role="none">
            <button type="button" class="nvqf-header-dropdown-option nvqf-text-size-opt" data-scale="90" role="menuitem">
                <span class="nvqf-header-dropdown-option__label">{{ __('Small') }}</span>
                <i class="ri-check-line nvqf-header-dropdown-option__suffix nvqf-text-size-check opacity-0" data-scale-icon="90" aria-hidden="true"></i>
            </button>
        </li>
        <li role="none">
            <button type="button" class="nvqf-header-dropdown-option nvqf-text-size-opt" data-scale="100" role="menuitem">
                <span class="nvqf-header-dropdown-option__label">{{ __('Default') }}</span>
                <i class="ri-check-line nvqf-header-dropdown-option__suffix nvqf-text-size-check text-primary" data-scale-icon="100" aria-hidden="true"></i>
            </button>
        </li>
        <li role="none">
            <button type="button" class="nvqf-header-dropdown-option nvqf-text-size-opt" data-scale="112" role="menuitem">
                <span class="nvqf-header-dropdown-option__label">{{ __('Large') }}</span>
                <i class="ri-check-line nvqf-header-dropdown-option__suffix nvqf-text-size-check opacity-0" data-scale-icon="112" aria-hidden="true"></i>
            </button>
        </li>
        <li role="none">
            <button type="button" class="nvqf-header-dropdown-option nvqf-text-size-opt" data-scale="125" role="menuitem">
                <span class="nvqf-header-dropdown-option__label">{{ __('Extra large') }}</span>
                <i class="ri-check-line nvqf-header-dropdown-option__suffix nvqf-text-size-check opacity-0" data-scale-icon="125" aria-hidden="true"></i>
            </button>
        </li>
    </ul>
</div>
