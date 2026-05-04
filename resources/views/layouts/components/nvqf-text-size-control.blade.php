{{-- Text size control for NVQF / registration dashboards (requires #nvqf-dashboard-root + nvqf-text-size-control.js) --}}
<div class="relative nvqf-text-size-control">
    <button type="button"
            id="nvqf-text-size-trigger"
            class="ti-btn ti-btn-soft-primary ti-btn-sm gap-1"
            aria-label="{{ __('Adjust text size') }}"
            title="{{ __('Text size') }}">
        <i class="ri-font-size text-lg"></i>
        <span class="hidden sm:inline">{{ __('Text size') }}</span>
        <i class="ri-arrow-down-s-line text-sm"></i>
    </button>
    <div id="nvqf-text-size-dropdown"
         class="absolute end-0 top-full mt-1 z-[110] min-w-[180px] rounded-lg border border-defaultborder dark:border-defaultborder/20 bg-body shadow-lg py-2 hidden">
        <div class="px-3 py-2 border-b border-defaultborder dark:border-defaultborder/20">
            <span class="text-sm font-medium text-defaulttextcolor dark:text-defaulttextcolor/90">{{ __('Display size') }}</span>
        </div>
        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="90">
            <span>{{ __('Small') }}</span>
            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="90"></i>
        </button>
        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="100">
            <span>{{ __('Default') }}</span>
            <i class="ri-check-line nvqf-text-size-check text-primary" data-scale-icon="100"></i>
        </button>
        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="112">
            <span>{{ __('Large') }}</span>
            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="112"></i>
        </button>
        <button type="button" class="nvqf-text-size-opt w-full px-3 py-2 text-left text-sm hover:bg-defaultborder/20 dark:hover:bg-defaultborder/10 flex items-center justify-between gap-2" data-scale="125">
            <span>{{ __('Extra large') }}</span>
            <i class="ri-check-line nvqf-text-size-check opacity-0" data-scale-icon="125"></i>
        </button>
    </div>
</div>
