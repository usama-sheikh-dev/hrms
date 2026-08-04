{{-- Edit employee: Filament form content + module panels (from hrms branch) --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-employee-create-premium'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$pageLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="min-w-0 mb-3"
            />

            @if(filled($this->alertMessage ?? null))
                <div class="mb-4">
                    <x-alert
                        :type="$this->alertType ?? ''"
                        :message="$this->alertMessage ?? ''"
                        :dismissible="true"
                        :autoDismiss="true"
                    />
                </div>
            @endif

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

                <div class="col-span-12 space-y-2 hrms-ref-form-wrap hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap">
                    {{ $this->content }}
                </div>
            </div>
        </div>
    </div>

    <x-hrms.flatpickr-date-init />

    @if(method_exists($this, 'openEmployeeModuleAction'))
        @include('filament.resources.hrms.employees.partials.employee-action-modals')
    @endif

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
