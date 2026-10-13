<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-employee-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$pageLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions
                        :view-url="$viewUrl ?? null"
                        :edit-url="$editUrl ?? null"
                        :list-url="$listUrl"
                    />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @if(filled($this->alertMessage ?? null))
                <x-alert
                    type="{{ $this->alertType ?? '' }}"
                    :message="$this->alertMessage ?? ''"
                    :dismissible="true"
                    :autoDismiss="true"
                />
            @endif

            <div wire:ignore wire:key="hrms-employee-module-header-static">
                @include('filament.resources.hrms.employees.partials.employee-record-header', [
                    'employee' => $employee,
                    'headingName' => $headingName ?? null,
                    'placementSteps' => $placementSteps ?? null,
                    'placementPath' => $placementPath ?? null,
                    'wingLabel' => $wingLabel ?? null,
                    'upperHierarchyPath' => $upperHierarchyPath ?? null,
                    'recordLabel' => $moduleTitle,
                ])
            </div>

            <div class="hrms-employee-view-sections mt-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4 md:p-5 shadow-sm hrms-ref-form-user-mgmt-layout">
                    @if($moduleKey === 'hospital_registration')
                        @include('filament.resources.hrms.employees.partials.hospital-registration-action-modal', [
                            'dedicatedPage' => true,
                        ])
                    @else
                        @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                            'moduleKey' => $moduleKey,
                            'moduleEpoch' => $moduleEpoch,
                        ])
                    @endif
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.employees.partials.employee-module-form-scripts')
    @include('partials.record-detail-styles')
</div>
