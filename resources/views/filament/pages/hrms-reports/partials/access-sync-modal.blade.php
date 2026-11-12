@php
    $latest = $this->getAccessSyncLatest();
    $latestStatus = strtolower((string) ($latest['status'] ?? ''));
    $latestBadgeClass = match ($latestStatus) {
        'success' => 'bg-success/10 text-success',
        'failed', 'error' => 'bg-danger/10 text-danger',
        'partial' => 'bg-warning/10 text-warning',
        default => 'bg-secondary/10 text-secondary',
    };
    $isSyncing = (bool) $this->isAccessSyncing;
@endphp

{{-- Always mounted: Alpine opens instantly; Livewire loads latest sync then reveals content.
     wire:poll must NOT live on the wire:ignore.self node — Livewire skips attribute morphs there,
     so the poller never attached after Start and the UI stayed stuck on "Starting…". --}}
@if($isSyncing)
    <div wire:key="access-sync-status-poller" wire:poll.1s="pollAccessSyncStatus" class="hidden" aria-hidden="true"></div>
@endif
<div
    wire:ignore.self
    class="fixed inset-0 z-[200] flex items-center justify-center p-4"
    x-data="{
        visible: @js((bool) $this->showAccessSyncModal),
        contentReady: @js((bool) $this->accessSyncContentReady),
        openNow() {
            this.visible = true;
            this.contentReady = false;
        },
        closeNow() {
            this.visible = false;
            this.contentReady = false;
            this.$wire.closeAccessSyncModal();
        },
    }"
    x-show="visible"
    x-cloak
    x-init="
        $wire.$watch('showAccessSyncModal', (value) => {
            if (value) {
                if (!visible) {
                    openNow();
                }
            } else {
                visible = false;
                contentReady = false;
            }
        });
        $wire.$watch('accessSyncContentReady', (value) => {
            contentReady = !!value;
        });
    "
    @open-access-sync-modal.window="openNow()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="hrms-access-sync-modal-title"
    @keydown.escape.window="if (visible) { closeNow(); }"
>
    <div class="absolute inset-0 bg-black/60" aria-hidden="true"></div>

    <div
        class="relative z-10 w-full max-w-lg box flex flex-col !bg-white dark:!bg-bodybg shadow-lg border border-defaultborder dark:border-defaultborder/20"
        @click.stop
    >
        <div class="box-header border-b border-defaultborder dark:border-defaultborder/10 shrink-0">
            <h5 class="box-title mb-0 flex items-center gap-2" id="hrms-access-sync-modal-title">
                <i class="ri-database-2-line text-primary" aria-hidden="true"></i>
                <span>{{ __('Biometric sync') }}</span>
            </h5>
        </div>

        {{-- Same in-modal loader as registry_sys settings edit modals --}}
        <div
            x-show="!contentReady"
            x-cloak
            class="box-body flex flex-col items-center justify-center py-16 min-h-[200px]"
            role="status"
            aria-live="polite"
        >
            <i class="ri-loader-4-line animate-spin text-2xl text-primary" aria-hidden="true"></i>
            <span class="text-sm font-semibold mt-3 text-defaulttextcolor">{{ __('Loading data…') }}</span>
        </div>

        <div
            x-show="!contentReady"
            x-cloak
            class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg"
        >
            <button
                type="button"
                class="ti-btn ti-btn-outline-secondary btn-wave waves-effect waves-light inline-flex items-center"
                @click="closeNow()"
            >
                <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
            </button>
        </div>

        <div x-show="contentReady" x-cloak>
            <div class="box-body space-y-4">
                @if($isSyncing)
                    @php
                        // Drive labels from monotonic UI stage (keeps Saving visible even if seed is fast).
                        $uiStage = (string) ($this->accessSyncUiStage ?: 'starting');
                        $isSeeding = $uiStage === 'saving';
                        $isPreparing = $uiStage === 'starting';

                        $stageOrder = ['starting' => 1, 'collecting' => 2, 'saving' => 3];
                        $currentRank = $stageOrder[$uiStage] ?? 1;

                        $phaseLabel = match ($uiStage) {
                            'saving' => __('Updating HRMS records'),
                            'collecting' => __('Collecting biometric records'),
                            default => __('Starting biometric sync'),
                        };

                        $markerStages = [
                            ['key' => 'starting', 'rank' => 1, 'label' => __('Starting')],
                            ['key' => 'collecting', 'rank' => 2, 'label' => __('Collecting')],
                            ['key' => 'saving', 'rank' => 3, 'label' => __('Saving')],
                            ['key' => 'done', 'rank' => 4, 'label' => __('Done')],
                        ];
                        // One continuous track: light grey by default; green only for completed segments.
                        // Track sits between node centers (12.5% inset on a 4-column row = 75% width).
                        $segmentCount = max(1, count($markerStages) - 1);
                        $completedSegments = max(0, min($segmentCount, $currentRank - 1));
                        $greenTrackWidthPercent = round(($completedSegments / $segmentCount) * 75, 2);
                    @endphp
                    <div class="flex flex-col items-center justify-center py-8 min-h-[180px]" role="status" aria-live="polite">
                        <i class="ri-loader-4-line animate-spin text-3xl text-primary" aria-hidden="true"></i>

                        <span class="text-base font-semibold mt-3 text-defaulttextcolor text-center">{{ $phaseLabel }}…</span>
                        <p class="text-xs text-textmuted mt-2 mb-0 text-center max-w-sm leading-relaxed">
                            @if($isSeeding)
                                {{ __('Biometric data is ready. We’re saving attendance and leave into HRMS now — you can disconnect VPN if you want.') }}
                            @elseif($isPreparing)
                                {{ __('Preparing the sync job. This usually takes a few seconds.') }}
                            @else
                                {{ __('We’re securely reading attendance and leave from the biometric system. Please keep your VPN connected.') }}
                            @endif
                        </p>

                        <div class="relative w-full max-w-sm mt-5" aria-label="{{ __('Sync stages') }}">
                            {{-- Full light track between first and last node centers --}}
                            <div class="pointer-events-none absolute top-2 left-[12.5%] right-[12.5%] h-0.5 -translate-y-1/2 rounded-full bg-slate-200 dark:bg-white/15" aria-hidden="true"></div>
                            {{-- Green fill only for completed stages (not the current in-progress one) --}}
                            <div
                                class="pointer-events-none absolute top-2 left-[12.5%] h-0.5 -translate-y-1/2 rounded-full bg-success transition-all duration-500"
                                style="width: {{ $greenTrackWidthPercent }}%;"
                                aria-hidden="true"
                            ></div>

                            <ol class="relative z-[1] mb-0 flex items-start justify-between gap-0">
                                @foreach($markerStages as $stage)
                                    @php
                                        $isFinalRow = $stage['key'] === 'done';
                                        $isCompleted = ! $isFinalRow && $stage['rank'] < $currentRank;
                                        $isCurrent = ! $isFinalRow && $stage['key'] === $uiStage;
                                        $isUpcoming = $isFinalRow || $stage['rank'] > $currentRank;
                                    @endphp
                                    <li class="flex-1 min-w-0 flex flex-col items-center text-center">
                                        <span
                                            @class([
                                                'w-4 h-4 rounded-full flex items-center justify-center',
                                                'bg-success text-white' => $isCompleted,
                                                'bg-primary text-white ring-2 ring-primary/20' => $isCurrent,
                                                'bg-slate-200 dark:bg-white/15 text-textmuted' => $isUpcoming,
                                            ])
                                            aria-hidden="true"
                                        >
                                            @if($isCompleted)
                                                <i class="ri-check-line text-[10px] leading-none"></i>
                                            @elseif($isCurrent)
                                                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                                            @endif
                                        </span>
                                        <span @class([
                                            'mt-1.5 text-[10px] leading-tight',
                                            'font-semibold text-success' => $isCompleted,
                                            'font-semibold text-primary' => $isCurrent,
                                            'font-medium text-textmuted' => $isUpcoming,
                                        ])>
                                            {{ $stage['label'] }}
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        <p class="text-[11px] text-textmuted mt-4 mb-0 text-center max-w-sm leading-snug">
                            {{ __('Feel free to close this window. Sync will keep running in the background.') }}
                        </p>
                    </div>

                    @if($latest !== null)
                        <div class="rounded-lg border border-slate-300 dark:border-white/25 px-3 py-2.5">
                            <p class="text-xs text-textmuted mb-1">{{ __('Previous completed sync') }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span class="font-medium text-defaulttextcolor">{{ $latest['syncedAtLabel'] ?? '—' }}</span>
                                <span @class(['badge', $latestBadgeClass])>{{ $latest['statusLabel'] ?? '—' }}</span>
                            </div>
                        </div>
                    @endif
                @elseif($this->showAccessSyncConfirm)
                    <div class="flex items-start gap-2.5 rounded-lg border border-warning/20 bg-warning/5 px-3 py-2.5">
                        <i class="ri-error-warning-line text-warning text-base shrink-0 mt-0.5" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-defaulttextcolor mb-1">
                                {{ __('Start biometric sync now?') }}
                            </p>
                            <p class="text-xs text-textmuted mb-0 leading-snug">
                                {{ __('Only employees with an Employee ID are updated. Unchanged records stay as they are.') }}
                            </p>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-defaulttextcolor mb-0">
                        {{ __('Import attendance and leave from the Access biometric database into HRMS.') }}
                    </p>

                    <div>
                        <p class="ti-form-label mb-2 block">{{ __('Last sync result') }}</p>

                        @if($latest === null)
                            <div class="rounded-lg border border-slate-300 dark:border-white/25 px-3 py-5 text-center">
                                <p class="text-sm text-textmuted mb-0">{{ __('No sync has been run yet.') }}</p>
                            </div>
                        @else
                            <div class="rounded-lg border border-slate-300 dark:border-white/25 overflow-hidden">
                                <dl class="mb-0 divide-y divide-slate-200 dark:divide-white/15 text-sm">
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('When') }}</dt>
                                        <dd class="mb-0 font-medium text-defaulttextcolor text-end">{{ $latest['syncedAtLabel'] ?? '—' }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('Status') }}</dt>
                                        <dd class="mb-0 text-end">
                                            <span @class(['badge', $latestBadgeClass])>{{ $latest['statusLabel'] ?? '—' }}</span>
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('Employees') }}</dt>
                                        <dd class="mb-0 font-medium text-defaulttextcolor text-end">{{ number_format((int) ($latest['employeeCount'] ?? 0)) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('Inserted') }}</dt>
                                        <dd class="mb-0 font-medium text-success text-end">{{ number_format((int) ($latest['insertedCount'] ?? 0)) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('Updated') }}</dt>
                                        <dd class="mb-0 font-medium text-primary text-end">{{ number_format((int) ($latest['updatedCount'] ?? 0)) }}</dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 px-3 py-2.5">
                                        <dt class="text-textmuted mb-0 ti-form-label">{{ __('Skipped') }}</dt>
                                        <dd class="mb-0 font-medium text-textmuted text-end">{{ number_format((int) ($latest['skippedCount'] ?? 0)) }}</dd>
                                    </div>
                                </dl>

                                @if(filled($latest['errorMessage'] ?? null))
                                    <div class="border-t border-slate-200 dark:border-white/15 px-3 py-2.5 bg-warning/5">
                                        <p class="text-xs text-textmuted mb-0 leading-snug">
                                            <i class="ri-information-line me-1"></i>{{ $latest['errorMessage'] }}
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-start gap-2 rounded-lg border border-primary/20 bg-primary/5 px-3 py-2">
                        <i class="ri-information-line text-primary text-base shrink-0 mt-0.5" aria-hidden="true"></i>
                        <p class="text-xs text-primary mb-0 leading-snug">
                            {{ __('Only employees with an Employee ID (badge) are synced. Existing rows are not wiped.') }}
                        </p>
                    </div>
                @endif
            </div>

            <div class="box-footer flex justify-end gap-2 border-t border-defaultborder dark:border-defaultborder/10 shrink-0 bg-white dark:bg-bodybg">
                @if($isSyncing)
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        @click="closeNow()"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Close') }}
                    </button>
                @elseif($this->showAccessSyncConfirm)
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        wire:click="cancelAccessSyncConfirm"
                        wire:loading.attr="disabled"
                        wire:target="confirmAccessSync"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
                        wire:click="confirmAccessSync"
                        wire:loading.attr="disabled"
                        wire:target="confirmAccessSync"
                    >
                        <span wire:loading.remove wire:target="confirmAccessSync" class="inline-flex items-center">
                            <i class="ri-play-circle-line me-1"></i>{{ __('Yes, start sync') }}
                        </span>
                        <span wire:loading wire:target="confirmAccessSync" class="inline-flex items-center">
                            <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Starting…') }}
                        </span>
                    </button>
                @else
                    <button
                        type="button"
                        class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center"
                        @click="closeNow()"
                    >
                        <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                    </button>
                    <button
                        type="button"
                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
                        wire:click="beginAccessSyncConfirm"
                    >
                        <i class="ri-refresh-line me-1"></i>{{ __('Start sync') }}
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
