@props([
    'pageTitle',
    'pageDescription' => null,
    'alertType' => '',
    'alertMessage' => '',
])

<div class="fi-hrms-shell hrms-ui-ref hrms-account-page">
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$pageTitle" class="mb-4 pt-1" />

            <x-alert
                type="{{ $alertType ?? '' }}"
                message="{{ $alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="hrms-account-banner flex items-center justify-center border-b border-slate-100 bg-slate-50/80 px-4 py-8 md:py-10">
                    <img
                        src="{{ asset('images/navttclogo.png') }}"
                        alt="{{ config('app.name', 'HRMS') }}"
                        class="h-16 md:h-20 w-auto object-contain"
                    >
                </div>

                @if(filled($pageDescription))
                    <div class="border-b border-slate-100 px-4 py-3 md:px-6 bg-white">
                        <p class="mb-0 text-sm text-slate-600">{{ $pageDescription }}</p>
                    </div>
                @endif

                <div class="box-body px-4 py-5 md:px-6 md:py-6">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</div>
