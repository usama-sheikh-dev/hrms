@php
    /** @var \App\Models\HrmsOrgUnit $unit */
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl }}" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                    </a>
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-hrms.org-unit-details-sections :unit="$unit" />
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
