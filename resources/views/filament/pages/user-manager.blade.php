{{-- Settings → Portal Access Manager list — Organizational Structure / Quotas pattern --}}
@php
    use App\Filament\Pages\HrmsUserManager;

    $isHistoryTab = (bool) ($isHistoryTab ?? false);
    $filterWireTarget = $isHistoryTab
        ? 'listSearch,roleFilter,statusFilter,dateFrom,dateTo,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,setActiveTab'
        : 'listSearch,tableRecordsPerPage,sortTableColumn,resetFilters,gotoPage,nextPage,previousPage,setActiveTab,revokeAccess';
    $hasActiveFilters = $this->hasActiveListFilters();
    $paginator = $this->getTableRecords();
    if ($isHistoryTab) {
        $colCount = 7;
    } else {
        $colCount = ! empty($canRevoke) ? 5 : 4;
    }
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-portal-access-manager'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Dashboard</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                @if (filled($createUrl ?? null))
                    <div class="btn-list">
                        <a href="{{ $createUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    </div>
                @endif
            </div>

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            <x-hrms.module-tabs
                wireMethod="setActiveTab"
                :active="$this->activeTab"
                :ariaLabel="__('Portal Access Manager roles')"
                :tabs="[
                    ['id' => HrmsUserManager::TAB_ADMIN, 'label' => __('Administrator'), 'icon' => 'ti ti-shield'],
                    ['id' => HrmsUserManager::TAB_DIRECTOR, 'label' => __('Director'), 'icon' => 'ti ti-user-star'],
                    ['id' => HrmsUserManager::TAB_AD_I, 'label' => __('AD-I'), 'icon' => 'ti ti-user-check'],
                    ['id' => HrmsUserManager::TAB_AD_II, 'label' => __('AD-II'), 'icon' => 'ti ti-user-cog'],
                    ['id' => HrmsUserManager::TAB_HISTORY, 'label' => __('History'), 'icon' => 'ti ti-history'],
                ]"
            />

            <div class="grid grid-cols-12 gap-x-6 mt-0">
                <div class="col-span-12">
                    <div class="box relative" wire:key="portal-access-{{ $this->activeTab }}">
                        @if ($isHistoryTab)
                            @include('filament.pages.partials.portal-access-history-filters', [
                                'boxTitle' => $boxTitle,
                                'historyRoleOptions' => $historyRoleOptions ?? [],
                                'historyStatusOptions' => $historyStatusOptions ?? [],
                                'showHistoryReset' => $showHistoryReset ?? false,
                                'filtersUiKey' => $filtersUiKey ?? 0,
                                'isExporting' => $isExporting ?? false,
                            ])
                        @else
                            <div class="box-header flex items-center justify-between flex-wrap gap-3">
                                <h5 class="box-title mb-0 shrink-0">{{ $boxTitle }}</h5>
                                <div class="flex items-center gap-3 flex-wrap flex-1 min-w-0 justify-end">
                                    <div class="relative w-full max-w-[300px] sm:w-[300px]">
                                        <input
                                            type="search"
                                            wire:model.live.debounce.300ms="listSearch"
                                            class="form-control pr-12 w-full"
                                            placeholder="{{ __('Search name / username / email...') }}"
                                            style="padding: 0.6rem 0.75rem !important;"
                                        >
                                    </div>
                                    @if ($hasActiveFilters)
                                        <button
                                            type="button"
                                            wire:click="resetFilters"
                                            class="ti-btn ti-btn-sm ti-btn-secondary btn-wave"
                                            title="{{ __('Reset all filters') }}"
                                        >
                                            <i class="ri-refresh-line me-1"></i>{{ __('Reset Filters') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endif

                        <div class="box-body" wire:key="portal-access-body-{{ $this->activeTab }}">
                            <div class="table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('name')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Name') }}</span>
                                                    @if ($this->getSortDirection('name') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('name') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('username')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Username') }}</span>
                                                    @if ($this->getSortDirection('username') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('username') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('email')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Email') }}</span>
                                                    @if ($this->getSortDirection('email') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('email') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($isHistoryTab)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('role')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Role') }}</span>
                                                        @if ($this->getSortDirection('role') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('role') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('status')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Status') }}</span>
                                                        @if ($this->getSortDirection('status') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('status') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @endif
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('grantedAt')">
                                                <div class="flex items-center gap-2">
                                                    <span>{{ __('Granted at') }}</span>
                                                    @if ($this->getSortDirection('grantedAt') === 'asc')
                                                        <i class="ri-arrow-up-s-line text-primary"></i>
                                                    @elseif ($this->getSortDirection('grantedAt') === 'desc')
                                                        <i class="ri-arrow-down-s-line text-primary"></i>
                                                    @else
                                                        <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                    @endif
                                                </div>
                                            </th>
                                            @if ($isHistoryTab)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80 cursor-pointer select-none hover:bg-gray-200 dark:hover:bg-gray-700" wire:click="sortTableColumn('revokedAt')">
                                                    <div class="flex items-center gap-2">
                                                        <span>{{ __('Revoked at') }}</span>
                                                        @if ($this->getSortDirection('revokedAt') === 'asc')
                                                            <i class="ri-arrow-up-s-line text-primary"></i>
                                                        @elseif ($this->getSortDirection('revokedAt') === 'desc')
                                                            <i class="ri-arrow-down-s-line text-primary"></i>
                                                        @else
                                                            <i class="ri-arrow-up-down-line text-gray-400"></i>
                                                        @endif
                                                    </div>
                                                </th>
                                            @elseif (! empty($canRevoke))
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody
                                        wire:loading.class="opacity-50"
                                        wire:target="{{ $filterWireTarget }}"
                                    >
                                        @forelse ($paginator as $row)
                                            @php
                                                $rowId = (int) $row->id;
                                                $username = trim((string) ($row->loginUsername ?? ''));
                                                $email = trim((string) ($row->loginEmail ?? ''));
                                                $grantedAt = $row->grantedAt
                                                    ? \Illuminate\Support\Carbon::parse($row->grantedAt)->format('Y-m-d H:i')
                                                    : '—';
                                                $revokedAt = $row->revokedAt
                                                    ? \Illuminate\Support\Carbon::parse($row->revokedAt)->format('Y-m-d H:i')
                                                    : '—';
                                                $isGranted = (int) ($row->isActive ?? 0) === 1;
                                            @endphp
                                            <tr wire:key="portal-grant-{{ $this->activeTab }}-{{ $rowId }}">
                                                <td class="text-start">{{ $this->displayName($row) }}</td>
                                                <td class="text-start">{{ $username !== '' ? $username : '—' }}</td>
                                                <td class="text-start">{{ $email !== '' ? $email : '—' }}</td>
                                                @if ($isHistoryTab)
                                                    <td class="text-start">
                                                        <span class="badge {{ $this->roleBadgeClassForId((int) $row->roleId) }}">
                                                            {{ $this->roleLabelForId((int) $row->roleId) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-start">
                                                        <span @class([
                                                            'badge',
                                                            'bg-success/10 text-success' => $isGranted,
                                                            'bg-danger/10 text-danger' => ! $isGranted,
                                                        ])>
                                                            {{ $this->statusLabel($row) }}
                                                        </span>
                                                    </td>
                                                @endif
                                                <td class="text-start">{{ $grantedAt }}</td>
                                                @if ($isHistoryTab)
                                                    <td class="text-start">{{ $revokedAt }}</td>
                                                @elseif (! empty($canRevoke))
                                                    <td onclick="event.stopPropagation()">
                                                        <div
                                                            class="hs-dropdown ti-dropdown relative inline-flex --prevent-on-load-init"
                                                            wire:key="portal-access-dd-{{ $this->activeTab }}-{{ $rowId }}"
                                                            data-table-actions-dropdown
                                                            data-hs-dropdown-strategy="fixed"
                                                        >
                                                            <button
                                                                type="button"
                                                                class="ti-btn ti-btn-sm ti-btn-secondary ti-dropdown-toggle hs-dropdown-toggle"
                                                                id="dropdownPortalAccess{{ $this->activeTab }}{{ $rowId }}"
                                                                aria-expanded="false"
                                                            >
                                                                {{ __('Actions') }}<i class="ri-arrow-down-s-line align-middle ms-1 inline-block"></i>
                                                            </button>
                                                            <ul
                                                                class="hs-dropdown-menu ti-dropdown-menu hidden"
                                                                aria-labelledby="dropdownPortalAccess{{ $this->activeTab }}{{ $rowId }}"
                                                            >
                                                                <li>
                                                                    <button
                                                                        type="button"
                                                                        class="ti-dropdown-item text-danger text-start w-full"
                                                                        x-data="{ confirmId: 'revoke-portal-{{ $this->activeTab }}-{{ $rowId }}', grantId: {{ $rowId }} }"
                                                                        x-on:click.prevent.stop="
                                                                            const rid = confirmId;
                                                                            const gid = grantId;
                                                                            const dd = $el.closest('.hs-dropdown');
                                                                            if (dd && window.HSDropdown) {
                                                                                try {
                                                                                    const inst = window.HSDropdown.getInstance(dd, true);
                                                                                    if (inst && typeof inst.close === 'function') inst.close();
                                                                                } catch (_) {}
                                                                            }
                                                                            const handler = (e) => {
                                                                                if (e?.detail?.id !== rid) return;
                                                                                window.removeEventListener('confirmation-modal:result', handler);
                                                                                if (e?.detail?.accepted) { $wire.revokeAccess(gid); }
                                                                            };
                                                                            window.addEventListener('confirmation-modal:result', handler);
                                                                            window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                                                                id: rid,
                                                                                title: @js(__('Revoke access')),
                                                                                message: @js(__('Revoke operations portal access for this user? They will land on Employee Self-Service.')),
                                                                                acceptText: @js(__('Revoke')),
                                                                                cancelText: @js(__('Cancel')),
                                                                                acceptIcon: 'ri-user-unfollow-line',
                                                                                cancelIcon: 'ri-close-line',
                                                                                variant: 'danger',
                                                                            }}));
                                                                        "
                                                                    >
                                                                        <i class="ri-user-unfollow-line me-2"></i>{{ __('Revoke') }}
                                                                    </button>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $colCount }}" class="text-center text-muted py-6">
                                                    {{ __('No records found.') }}
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>

                                <div
                                    wire:loading.flex
                                    wire:target="{{ $filterWireTarget }}"
                                    class="absolute inset-0 items-center justify-center bg-white/70 dark:bg-black/65 backdrop-blur-md z-30"
                                >
                                    <div class="flex items-center gap-2 rounded-md bg-white dark:bg-bodybg px-4 py-2 shadow-lg border border-defaultborder dark:border-defaultborder/20 text-primary">
                                        <i class="ri-loader-4-line animate-spin text-[1.05rem]"></i>
                                        <span class="text-sm font-semibold">{{ __('Loading table...') }}</span>
                                    </div>
                                </div>
                            </div>

                            @if ($paginator->hasPages() || $paginator->total() > 0)
                                <div class="flex flex-wrap items-center justify-between gap-3 mt-4">
                                    <div class="text-sm text-muted">
                                        {{ __('Showing :from–:to of :total', [
                                            'from' => $paginator->firstItem() ?? 0,
                                            'to' => $paginator->lastItem() ?? 0,
                                            'total' => $paginator->total(),
                                        ]) }}
                                    </div>
                                    <div>
                                        {{ $paginator->links() }}
                                    </div>
                                </div>
                            @endif
                        </div>

                        <x-hrms.list-tab-loading-overlay wireTarget="setActiveTab" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
