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

            @include('filament.resources.hrms.employees.partials.employee-record-header', [
                'employee' => $employee,
                'headingName' => $headingName ?? null,
                'placementSteps' => $placementSteps ?? null,
                'placementPath' => $placementPath ?? null,
                'wingLabel' => $wingLabel ?? null,
                'upperHierarchyPath' => $upperHierarchyPath ?? null,
                'recordLabel' => __('Edit employee'),
            ])

            @php
                $focusedEmployeeModule = $this->focusedEmployeeModule ?? null;
            @endphp

            <div class="hrms-employee-view-sections">
            <div class="ad-steps-head">
                <div>
                    <h2>{{ __('Employee Profile') }}</h2>
                    <p>{{ __('Expand any section to edit employee information.') }}</p>
                </div>
            </div>

            <div class="ad-accordion hrms-employee-create-premium" wire:key="hrms-employee-edit-panels">
                <x-hrms.ad-accordion-step
                    step-key="personal-information"
                    icon="ri-user-line"
                    :title="__('Personal information')"
                    mode="form"
                    :show-progress="false"
                    lazy-method="focusEmployeeModule"
                    :ready="$focusedEmployeeModule === 'personal-information'"
                    :close-others="true"
                >
                    <div
                        class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap"
                        wire:key="hrms-module-body-personal-information-{{ $focusedEmployeeModule === 'personal-information' ? 'focus' : 'idle' }}"
                    >
                        @if($focusedEmployeeModule === 'personal-information')
                            <form
                                id="hrms-personal-information-form"
                                wire:submit="savePersonalInformation"
                                novalidate
                                class="w-full"
                            >
                                @include('filament.resources.hrms.employees.partials.personal-information-fields')
                            </form>
                        @endif
                    </div>
                </x-hrms.ad-accordion-step>

                <x-hrms.ad-accordion-step
                    step-key="employment-detail"
                    icon="ri-briefcase-4-line"
                    :title="__('Employment Detail')"
                    mode="form"
                    :show-progress="false"
                    lazy-method="focusEmployeeModule"
                    :ready="$focusedEmployeeModule === 'employment-detail'"
                    :close-others="true"
                >
                    <div
                        class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap"
                        wire:key="hrms-module-body-employment-detail-{{ $focusedEmployeeModule === 'employment-detail' ? 'focus' : 'idle' }}"
                    >
                        @if($focusedEmployeeModule === 'employment-detail')
                            <form
                                id="hrms-employment-detail-form"
                                wire:submit="saveEmploymentDetail"
                                novalidate
                                class="w-full"
                            >
                                @include('filament.resources.hrms.employees.partials.employment-detail-fields')
                            </form>
                        @endif
                    </div>
                </x-hrms.ad-accordion-step>

                @include('filament.resources.hrms.employees.partials.employee-edit-module-sections', [
                    'panelsOnly' => true,
                ])
            </div>
            </div>{{-- /.hrms-employee-view-sections --}}
        </div>
    </div>

    <x-hrms.flatpickr-date-init />
    @include('filament.resources.hrms.employees.partials.family-members-editor-script')

    {{-- Overlay modals only when one is active — skip heavy partial on every accordion hydrate. --}}
    @if(method_exists($this, 'openEmployeeModuleAction') && filled($this->activeEmployeeActionModal ?? null))
        @include('filament.resources.hrms.employees.partials.employee-action-modals')
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
    @php
        $hasFieldErrors = method_exists($this, 'getErrorBag') && $this->getErrorBag()->isNotEmpty();
    @endphp
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('hrms-scroll-to-top', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
        // Collapse Alpine panels on show / SPA navigate — but not while field errors need to stay visible.
        document.addEventListener('livewire:navigated', () => {
            @unless($hasFieldErrors)
                window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
            @endunless
        });
        @unless($hasFieldErrors)
            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
        @endunless
    </script>

    {{-- Styles last: a leading <style> on Edit was taking wire:id and breaking Alpine/$wire on accordion toggles. --}}
    @include('partials.record-detail-styles')
    @include('partials.ad-accordion-styles')
</div>
