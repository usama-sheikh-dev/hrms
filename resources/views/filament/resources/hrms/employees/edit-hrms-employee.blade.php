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

            {{-- Edit Employee: toast-only (Filament Notification). Banner alerts stay on other pages. --}}

            <div class="grid grid-cols-12 gap-x-6 min-w-0">
                @php
                    $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
                @endphp
                @if(! empty($hrmsFormErrors))
                    <div class="col-span-12 mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                        <p class="font-semibold mb-1">{{ __('Please fix the following errors:') }}</p>
                        <ul class="mt-2 list-inside list-disc text-sm space-y-1">
                            @foreach($hrmsFormErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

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
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('hrms-scroll-to-top', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
        // Collapse Alpine panels (Personal / Employment) on show / SPA navigate.
        document.addEventListener('livewire:navigated', () => {
            window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
        });
        window.dispatchEvent(new CustomEvent('hrms-employee-panels-close'));
    </script>
</div>
