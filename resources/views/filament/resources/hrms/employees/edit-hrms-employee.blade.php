{{-- Edit employee: Create-style boxes + form wire:submit for reliable personal save --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-employee-create-premium', 'hrms-employee-form'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$pageLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="min-w-0 mb-3"
            />

            {{-- Validation shows under fields inside each panel (no page-top error list). --}}

            <div class="grid grid-cols-12 gap-x-6 min-w-0">
                {{-- Accordion stack — spacing via inline margin on each slot (1rem) --}}
                <div class="col-span-12 hrms-employee-panels hrms-employee-edit-panels" wire:key="hrms-employee-edit-panels">
                    <div class="hrms-emp-panel-slot" style="margin-bottom: 1rem !important;">
                        <x-hrms.collapsible-section
                            :title="__('Personal information')"
                            icon="ri-user-line"
                            key="personal-information"
                            :open="false"
                        >
                            <div class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap">
                                <form
                                    id="hrms-personal-information-form"
                                    wire:submit="savePersonalInformation"
                                    novalidate
                                    class="w-full"
                                >
                                    @include('filament.resources.hrms.employees.partials.personal-information-fields')
                                </form>
                            </div>
                        </x-hrms.collapsible-section>
                    </div>

                    <div class="hrms-emp-panel-slot" style="margin-bottom: 1rem !important;">
                        <x-hrms.collapsible-section
                            :title="__('Employment Detail')"
                            icon="ri-briefcase-4-line"
                            key="employment-detail"
                            :open="false"
                        >
                            <div class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap">
                                <form
                                    id="hrms-employment-detail-form"
                                    wire:submit="saveEmploymentDetail"
                                    novalidate
                                    class="w-full"
                                >
                                    @include('filament.resources.hrms.employees.partials.employment-detail-fields')
                                </form>
                            </div>
                        </x-hrms.collapsible-section>
                    </div>

                    @include('filament.resources.hrms.employees.partials.employee-edit-module-sections', [
                        'panelsOnly' => true,
                    ])
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />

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
</div>
