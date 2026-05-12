{{-- Matches User Management create/edit: page-header-breadcrumb, stacked theme .box sections (Filament sections styled in filament/custom-styles). --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">

            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 min-w-0">
                <div class="min-w-0">
                    <nav aria-label="Breadcrumb">
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item">
                                <a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a>
                            </li>
                            <li class="breadcrumb-item">
                                <a href="{{ $listUrl }}">{{ $sectionLabel }}</a>
                            </li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $pageLabel }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2 shrink-0">
                    <a href="{{ $listUrl }}"
                       class="ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave shadow-sm inline-flex items-center justify-center gap-1.5">
                        <i class="ri-arrow-left-line"></i>{{ $backLabel }}
                    </a>
                </div>
            </div>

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

                <div class="col-span-12 space-y-3 hrms-ref-form-wrap hrms-ref-form-user-mgmt-layout">
                    {{ $this->content }}
                </div>
            </div>

        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
