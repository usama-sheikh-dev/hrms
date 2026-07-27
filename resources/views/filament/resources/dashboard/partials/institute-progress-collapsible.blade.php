@php
    $sectionId = (string) ($sectionId ?? 'registration');
    $title = $title ?? 'Institute Registration Progress';
    $meta = $meta ?? null;
    $badgeClass = $badgeClass ?? null;
    $badgeIcon = $badgeIcon ?? null;
    $badgeLabel = $badgeLabel ?? null;
    $viewUrl = $viewUrl ?? null;
    $progressRootId = $progressRootId ?? ('nvqf-institute-progress-'.$sectionId);
    $paletteInlineStyle = $paletteInlineStyle ?? '';
    $stepTitles = $stepTitles ?? null;
    $totalPercentage = (int) ($progress['total_percentage'] ?? 0);
@endphp

<div class="border border-defaultborder dark:border-defaultborder/10 rounded-lg overflow-hidden bg-white dark:bg-bodybg shadow-sm">
    <button
        type="button"
        class="w-full flex items-center justify-between gap-4 p-4 text-left hover:bg-defaultbackground/60 dark:hover:bg-bodybg transition-colors duration-150"
        @click="toggleSection(@js($sectionId))"
        :aria-expanded="openSectionId === @js($sectionId)"
    >
        <div class="flex items-center gap-3 flex-1 min-w-0">
            <div class="w-10 h-10 rounded-lg bg-primary/10 dark:bg-primary/20 flex items-center justify-center flex-shrink-0">
                <i class="ri-dashboard-3-line text-primary text-lg leading-none"></i>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="font-semibold text-base text-defaulttextcolor dark:text-white mb-0">
                        {{ $title }}
                    </h3>
                    @if($badgeClass && $badgeLabel)
                        <span class="{{ $badgeClass }} text-xs font-medium px-2 py-1 inline-flex items-center gap-1">
                            @if($badgeIcon)
                                <i class="{{ $badgeIcon }} text-[0.7rem]"></i>
                            @endif
                            {{ $badgeLabel }}
                        </span>
                    @endif
                    <span class="badge bg-primary/10 text-primary text-xs font-medium px-2 py-1">
                        {{ $totalPercentage }}% complete
                    </span>
                </div>
                @if($meta)
                    <p class="text-xs text-textmuted mt-1 mb-0">{{ $meta }}</p>
                @endif
            </div>
        </div>
        <div class="flex items-center gap-2 flex-shrink-0">
            @if($viewUrl)
                <a
                    href="{{ $viewUrl }}"
                    class="ti-btn ti-btn-sm ti-btn-outline-primary hidden sm:inline-flex"
                    onclick="event.stopPropagation()"
                >
                    <i class="ri-eye-line me-1"></i>View
                </a>
            @endif
            <span class="text-xs text-muted hidden sm:inline-block" x-show="openSectionId !== @js($sectionId)">Click to expand</span>
            <i class="ri-arrow-down-s-line text-xl text-muted transition-transform duration-300"
               :class="openSectionId === @js($sectionId) ? 'rotate-180' : ''"></i>
        </div>
    </button>

    <div
        x-show="openSectionId === @js($sectionId)"
        x-collapse
        class="border-t border-defaultborder dark:border-defaultborder/10 bg-defaultbackground/40 dark:bg-bodybg"
    >
        <div class="p-4 sm:p-5">
            @include('filament.resources.dashboard.partials.institute-progress-graph', [
                'progress' => $progress,
                'progressRootId' => $progressRootId,
                'paletteInlineStyle' => $paletteInlineStyle,
                'stepTitles' => $stepTitles,
            ])
        </div>
    </div>
</div>
