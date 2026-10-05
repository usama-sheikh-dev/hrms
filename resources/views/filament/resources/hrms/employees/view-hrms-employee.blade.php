<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses()))>
    @php
        /** @var \App\Models\HrmsEmployee $employee */
        $resolvedPlacementSteps = (is_array($placementSteps ?? null) && $placementSteps !== [])
            ? $placementSteps
            : \App\Support\HrmsEmployeeViewData::placementSteps($employee);
        $resolvedPlacementPath = filled($placementPath ?? null)
            ? (string) $placementPath
            : \App\Support\HrmsEmployeeViewData::placementPath($employee);
        if ($resolvedPlacementPath === '' && $resolvedPlacementSteps !== []) {
            $resolvedPlacementPath = collect($resolvedPlacementSteps)->pluck('name')->filter()->implode(' › ');
        }
        $resolvedWingLabel = filled($wingLabel ?? null)
            ? (string) $wingLabel
            : \App\Support\HrmsEmployeeViewData::wingLabel($employee);
        $resolvedUpperHierarchyPath = filled($upperHierarchyPath ?? null)
            ? (string) $upperHierarchyPath
            : \App\Support\HrmsEmployeeViewData::upperHierarchyPath($employee);
        $resolvedUpperHierarchySteps = (is_array($upperHierarchySteps ?? null) && $upperHierarchySteps !== [])
            ? $upperHierarchySteps
            : \App\Support\HrmsEmployeeViewData::upperHierarchySteps($employee);
    @endphp

    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.resources.hrms.employees.partials.employee-record-header', [
                'employee' => $employee,
                'headingName' => $headingName ?? null,
                'placementSteps' => $resolvedPlacementSteps,
                'placementPath' => $resolvedPlacementPath,
                'wingLabel' => $resolvedWingLabel,
                'upperHierarchyPath' => $resolvedUpperHierarchyPath,
                'recordLabel' => __('Employee record'),
            ])

            <x-hrms.employee-details-sections
                layout="record"
                :show-hero="false"
                :employee="$employee"
                :heading-name="$headingName"
                :role-label="$roleLabel"
                :placement-steps="$resolvedPlacementSteps"
                :placement-path="$resolvedPlacementPath"
                :wing-label="$resolvedWingLabel"
                :upper-hierarchy-path="$resolvedUpperHierarchyPath"
                :upper-hierarchy-steps="$resolvedUpperHierarchySteps"
            />
        </div>
    </div>

    <x-media-preview-modal />

    @include('filament.resources.hrms.partials.livewire-page-tail')

    {{-- Styles last so a leading <style> cannot steal wire:id from the Livewire root. --}}
    @include('partials.record-detail-styles')
    @include('partials.ad-accordion-styles')
</div>
