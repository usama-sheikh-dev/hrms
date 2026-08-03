@php
    /** @var \App\Models\HrmsEmployee $employee */
@endphp

{{-- Match registration_sys view pages: Home crumb, Edit/Back, stacked box sections --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-hrms.employee-details-sections
                layout="cards"
                :employee="$employee"
                :heading-name="$headingName"
                :role-label="$roleLabel"
                :placement-steps="$placementSteps"
            />
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
