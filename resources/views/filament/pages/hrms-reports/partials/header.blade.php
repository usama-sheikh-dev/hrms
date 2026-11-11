@props([
    'reportTitle',
    'showAccessSyncButton' => false,
])

<div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
    <div>
        <nav>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ \App\Filament\Resources\Dashboard\Pages\Dashboard::getUrl() }}">{{ __('Dashboard') }}</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ \App\Support\HrmsReportCatalog::indexUrl() }}">{{ __('Reports') }}</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">{{ $reportTitle }}</li>
            </ol>
        </nav>
    </div>
    @if($showAccessSyncButton)
        <div class="btn-list">
            <button
                type="button"
                class="ti-btn ti-btn-primary !border-0 btn-wave"
                title="{{ __('Sync attendance & leave from Access biometric DB') }}"
                @click="window.dispatchEvent(new CustomEvent('open-access-sync-modal'))"
                wire:click="openAccessSyncModal"
            >
                <i class="ri-database-2-line me-1"></i>{{ __('Sync biometric data') }}
            </button>
        </div>
    @endif
</div>
