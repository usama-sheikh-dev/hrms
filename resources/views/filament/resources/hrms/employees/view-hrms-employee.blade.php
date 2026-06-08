@php
    /** @var \App\Models\HrmsEmployee $employee */
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-employee-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                <x-slot name="actions">
                    <div class="btn-list flex flex-wrap items-center justify-end gap-2">
                        <a href="{{ $listUrl }}" class="ti-btn ti-btn-secondary btn-wave">
                            <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                        </a>
                        @if($editUrl ?? null)
                            <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave hrms-page-create-btn">
                                <i class="ri-edit-line me-1"></i>{{ __('Edit') }}
                            </a>
                        @endif
                    </div>
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-hrms.employee-details-sections
                layout="unified"
                :show-project="false"
                :employee="$employee"
                :heading-name="$headingName"
                :role-label="$roleLabel"
                :placement-steps="$placementSteps"
            />
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
