@props([
    'editUrl' => null,
    'viewUrl' => null,
    'listUrl' => null,
    'editLabel' => 'Edit',
    'viewLabel' => 'View',
])

{{-- Match registration_sys / HRMS view header actions --}}
@if(filled($viewUrl))
    <a href="{{ $viewUrl }}" class="ti-btn ti-btn-primary btn-wave">
        <i class="ri-eye-line me-1"></i>{{ __($viewLabel) }}
    </a>
@endif
@if(filled($editUrl))
    <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary btn-wave">
        <i class="ri-pencil-line me-1"></i>{{ __($editLabel) }}
    </a>
@endif
@if(filled($listUrl))
    <a href="{{ $listUrl }}" class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
        <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
    </a>
@endif
{{ $slot }}
