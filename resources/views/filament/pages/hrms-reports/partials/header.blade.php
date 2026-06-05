@props([
    'reportTitle',
    'showBack' => true,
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
    @if($showBack)
        <div class="btn-list flex gap-2">
            <a href="{{ \App\Support\HrmsReportCatalog::indexUrl() }}"
               class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
            </a>
        </div>
    @endif
</div>
