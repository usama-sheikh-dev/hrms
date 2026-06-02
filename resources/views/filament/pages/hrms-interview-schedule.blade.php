{{-- Same shell as department/employee create: hrms-form-page (breadcrumb, error summary, UM-style sections). --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">

            <x-reusable-page-breadcrumb
                :current="$pageLabel ?? 'Schedule interview'"
                :section-label="$sectionLabel ?? null"
                :section-url="$listUrl ?? null"
                class="min-w-0 mb-2"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl ?? \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl() }}"
                       class="ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave shadow-sm inline-flex items-center justify-center gap-1.5">
                        <i class="ri-arrow-left-line"></i>{{ $backLabel ?? 'Back' }}
                    </a>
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

                @if(filled($this->alertMessage ?? '') && filled($this->alertType ?? '') && ($this->alertType ?? '') === 'error')
                    <div class="col-span-12 mb-4">
                        <x-alert type="{{ $this->alertType }}" message="{{ $this->alertMessage }}" :dismissible="true" :autoDismiss="false" />
                    </div>
                @endif

                <div class="col-span-12 space-y-3 hrms-ref-form-wrap hrms-ref-form-user-mgmt-layout">
                    @include('filament.resources.hrms.recruitment.partials.interview-schedule-form-sections')
                </div>
            </div>

        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
