{{--
  Swiper / KPI strip icons — same SVG shell as sidebar .side-menu__icon (viewBox 0 0 24 24, stroke-width 2)
  Sized via .nvqf-kpi-svg in _nvqf-dashboard.scss
  @param string $name Icon key
  @param string|null $colorClass Optional: nvqf-palette-icon | text-white
--}}
@php
    $colorClass = $colorClass ?? 'nvqf-palette-icon';
    $isWhite = $colorClass === 'text-white';
    $svgClass = 'nvqf-kpi-svg shrink-0 ' . ($isWhite ? 'text-white' : 'nvqf-palette-icon');
@endphp
@switch($name)
    @case('institute')
        {{-- Same paths as sidebar “Institutes” menu icon --}}
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="2" y="3" width="20" height="14" rx="2" />
            <path d="M8 21h8M12 17v4" />
        </svg>
        @break
    @case('assessor-badge')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="2" y="5" width="20" height="14" rx="2" />
            <circle cx="8" cy="12" r="2" />
            <path d="M14 10h4M14 14h3" />
        </svg>
        @break
    @case('convenors')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        @break
    @case('government')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 21h18" />
            <path d="M5 21V7l8-4v18" />
            <path d="M19 21V11l-6-3" />
            <path d="M9 9h.01M9 13h.01M9 17h.01" />
        </svg>
        @break
    @case('private-building')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18" />
            <path d="M6 12h12" />
            <path d="M6 16h12" />
            <path d="M10 6h4" />
        </svg>
        @break
    @case('qab-buildings')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 22h20" />
            <path d="M4 22V8l4-2v16" />
            <path d="M10 22V4l4-2v20" />
            <path d="M16 22v-8l4-2v10" />
        </svg>
        @break
    @case('enrollment-user')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20a8 8 0 0 1 16 0" />
        </svg>
        @break
    @case('enrollment-cap')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z" />
            <path d="M6 12v5c0 2 2 3 6 3s6-1 6-3v-5" />
        </svg>
        @break
    @case('convenor-clipboard')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2" />
            <rect x="8" y="2" width="8" height="4" rx="1" />
            <path d="M9 14h6M9 18h4" />
        </svg>
        @break
    @case('staff-briefcase')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="2" y="7" width="20" height="14" rx="2" />
            <path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2" />
        </svg>
        @break
    @case('visit-calendar')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="2" />
            <path d="M16 2v4M8 2v4M3 10h18" />
            <path d="M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01" />
        </svg>
        @break
    @case('visit-progress')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <path d="M12 6v6l4 2" />
        </svg>
        @break
    @case('visit-completed')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="12" r="10" />
            <path d="M9 12l2 2 4-4" />
        </svg>
        @break
    @case('qualifications-book')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
            <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
            <path d="M8 7h8M8 11h6" />
        </svg>
        @break
    @case('competencies-list')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
            <path d="M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v0a2 2 0 0 1-2 2h-2a2 2 0 0 1-2-2z" />
            <path d="M9 12h6M9 16h6" />
        </svg>
        @break
    @case('staff-team')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
            <circle cx="9" cy="7" r="4" />
            <path d="M23 21v-2a4 4 0 0 0-3-3.87" />
            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
        </svg>
        @break
    @case('teacher')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <circle cx="12" cy="8" r="4" />
            <path d="M4 20a8 8 0 0 1 16 0" />
            <path d="M12 14v3" />
            <path d="M10 17h4" />
        </svg>
        @break
    @case('classroom')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M4 22V4a1 1 0 0 1 1-1h14a1 1 0 0 1 1v18" />
            <path d="M4 12h16" />
            <path d="M10 8h4" />
        </svg>
        @break
    @case('lab')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M9 3h6" />
            <path d="M10 9V7.5a4 4 0 0 1 8 0V9" />
            <path d="M6 21h12l-1-9H7l-1 9z" />
            <path d="M8 14h8" />
        </svg>
        @break
    @case('cctv')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14.5 4h2.2a1 1 0 0 1 .9.55l1.8 3.6a1 1 0 0 1 .1.45V18a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a1 1 0 0 1 .1-.45l1.8-3.6A1 1 0 0 1 4.9 4h2.2" />
            <path d="M12 16a4 4 0 1 0 0-8 4 4 0 0 0 0 8z" />
        </svg>
        @break
    @case('fire-safety')
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M12 3c-2 4-6 5-6 10a6 6 0 0 0 12 0c0-5-4-6-6-10z" />
            <path d="M12 17a3 3 0 0 0 0-6" />
        </svg>
        @break
    @default
        <svg xmlns="http://www.w3.org/2000/svg" class="{{ $svgClass }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="2" />
        </svg>
@endswitch
