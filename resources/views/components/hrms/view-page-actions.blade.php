@props([
    'editUrl' => null,
    'listUrl' => null,
    'editLabel' => 'Edit',
])

{{-- Match registration_sys view header: primary Edit + outline Back --}}
@if(filled($editUrl))
    <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave">
        <i class="ri-pencil-line me-1"></i>{{ $editLabel }}
    </a>
@endif
@if(filled($listUrl))
    <a href="{{ $listUrl }}" class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
        <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
    </a>
@endif
{{ $slot }}
