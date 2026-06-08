{{-- Matches User Management create/edit: page-header-breadcrumb, stacked theme .box sections (Filament sections styled in filament/custom-styles). --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-employee-create-premium'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">

            <x-reusable-page-breadcrumb
                :current="$pageLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="min-w-0 mb-2"
            >
                <x-slot name="actions">
                    <x-reusable-back-link :href="$listUrl" :text="$backLabel" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-x-6 min-w-0">
                @php
                    $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
                @endphp
                @if(! empty($hrmsFormErrors))
                    <div class="col-span-12 mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                        <p class="font-semibold">Please fix the following errors:</p>
                        <ul class="mt-2 list-inside list-disc text-sm">
                            @foreach($hrmsFormErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="col-span-12 hrms-ref-form-wrap hrms-ref-form-user-mgmt-layout">
                    {{ $this->content }}
                </div>
            </div>

        </div>
    </div>

    <x-hrms.flatpickr-date-init />

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
