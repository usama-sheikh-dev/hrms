{{-- HRMS list: light canvas + white card (reference QDS-style table shell) --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4 pt-1">
                <nav class="hrms-ref-breadcrumb min-w-0" aria-label="Breadcrumb">
                    <ol class="breadcrumb mb-0 flex flex-wrap items-center gap-x-1 text-sm">
                        <li class="breadcrumb-item">
                            <a href="{{ route('filament.admin.pages.dashboard') }}" class="hrms-ref-bc-link">Dashboard</a>
                        </li>
                        {{-- One divider: Bootstrap ::before on .breadcrumb-item — never duplicate with a "/" <li> --}}
                        <li class="breadcrumb-item active text-slate-700 font-medium truncate" aria-current="page">{{ $breadcrumbLabel }}</li>
                    </ol>
                </nav>
                <div class="btn-list shrink-0">
                    @if(filled($createUrl ?? null))
                        <a href="{{ $createUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-add-line me-1"></i>{{ $createLabel }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            {{ $this->content }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
