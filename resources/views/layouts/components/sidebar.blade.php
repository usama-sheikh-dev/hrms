@php
    $sidebarBadgeLogo = file_exists(public_path('images/navttclogo.png'))
        ? asset('images/navttclogo.png')
        : asset('images/navttcfavicon.png');
@endphp

<aside class="app-sidebar nvqf-sidebar" id="sidebar">
    <div class="main-sidebar-header sidebar-brand-header">
        <a href="{{ route('filament.admin.pages.dashboard') }}" class="header-logo sidebar-brand-header__link block w-full no-underline text-inherit transition-opacity hover:opacity-[0.98]">
            <div class="logo-area">
                <div class="logo-badge" aria-hidden="true">
                    <img src="{{ $sidebarBadgeLogo }}" alt="" class="logo-badge__img" width="40" height="40" loading="eager" decoding="async">
                </div>
                <div class="logo-name">{{ config('app.name', 'HRMS') }}</div>
                    <div class="logo-sub">{{ config('app.tagline', 'Human Resources Management System') }}</div>
            </div>
        </a>
    </div>

    <div class="main-sidebar nvqf-sidebar__body">
        <div id="sidebar-scroll" class="nvqf-sidebar__scroll">
            <nav class="main-menu-container nav nav-pills flex-col sub-open nvqf-sidebar__nav">
                <div class="slide-left" id="slide-left">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"><path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z"></path></svg>
                </div>

                <ul class="main-menu">
                    <li class="slide__category slide__category--accent-overview"><span class="category-name">Overview</span></li>

                    <li class="slide {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('filament.admin.pages.dashboard') }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                            <svg xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1" />
                                <rect x="14" y="3" width="7" height="7" rx="1" />
                                <rect x="3" y="14" width="7" height="7" rx="1" />
                                <rect x="14" y="14" width="7" height="7" rx="1" />
                            </svg>
                            <span class="side-menu__label">{{ __('Dashboard') }}</span>
                            {{-- Future: HR metrics / charts on this page (route stays stable for sidebar + homeUrl). --}}
                        </a>
                    </li>

                    @php
                        $canHrms = auth()->check() && \App\Support\Hrms::can(auth()->user());
                    @endphp
                    @if($canHrms)
                        @foreach([
                            \App\Support\HrmsOrganogram::LEVEL_HEAD,
                            \App\Support\HrmsOrganogram::LEVEL_WING,
                            \App\Support\HrmsOrganogram::LEVEL_SECTION,
                            \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1,
                            \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2,
                        ] as $orgLevel)
                            @php
                                $orgActive = request()->routeIs('filament.admin.resources.hrms-org-units.*')
                                    && request()->query('level', \App\Support\HrmsOrganogram::LEVEL_WING) === $orgLevel;
                                $orgUrl = \App\Filament\Resources\HrmsOrgUnits\HrmsOrgUnitResource::listUrlForLevel($orgLevel);
                            @endphp
                            <li class="slide {{ $orgActive ? 'active' : '' }}">
                                <a href="{{ $orgUrl }}" class="side-menu__item {{ $orgActive ? 'active' : '' }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                                    <span class="side-menu__label">{{ __( \App\Support\HrmsOrganogram::LEVEL_LABELS[$orgLevel] ?? $orgLevel) }}</span>
                                </a>
                            </li>
                        @endforeach

                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-designations.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsDesignations\HrmsDesignationResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-designations.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.25 2.25 0 00-1.935-2.166 45.03 45.03 0 00-2.136-.326 44.813 44.813 0 00-6.378 0c-.856.034-1.705.122-2.136.326A2.25 2.25 0 004.5 14.15M20.25 14.15L15 9.75m5.25 4.65L9 4.5" /></svg>
                                <span class="side-menu__label">{{ __('Designations') }}</span>
                            </a>
                        </li>

                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-employees.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-employees.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" /></svg>
                                <span class="side-menu__label">{{ __('Employees') }}</span>
                            </a>
                        </li>

                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_ATTENDANCE', 'read'))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-attendances.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsAttendances\HrmsAttendanceResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-attendances.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span class="side-menu__label">{{ __('Attendance') }}</span>
                            </a>
                        </li>
                        @endif
                        {{-- Leave Management + My leave — hidden per current scope (pages remain registered). --}}
                        {{--
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_LEAVE', 'read'))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-leave-requests.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-leave-requests.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5a2.25 2.25 0 002.25-2.25m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5a2.25 2.25 0 012.25 2.25v7.5" /></svg>
                                <span class="side-menu__label">{{ __('Leave Management') }}</span>
                            </a>
                        </li>
                        @if(\App\Support\HrmsLeaveAccess::authEmployeeId(auth()->user()))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.my-leave') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\MyHrmsLeave::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.my-leave') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" /></svg>
                                <span class="side-menu__label">{{ __('My leave') }}</span>
                            </a>
                        </li>
                        @endif
                        @endif
                        --}}
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'read'))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-jobs.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsJobs\HrmsJobResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-jobs.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.25 2.25 0 00-1.935-2.166 45.03 45.03 0 00-2.136-.326 44.813 44.813 0 00-6.378 0c-.856.034-1.705.122-2.136.326A2.25 2.25 0 004.5 14.15M20.25 14.15L15 9.75m5.25 4.65L9 4.5" /></svg>
                                <span class="side-menu__label">{{ __('Job postings') }}</span>
                            </a>
                        </li>
                        {{-- Hiring pipeline, schedule interview, onboarding — hidden per wireframe scope (keep Job postings). --}}
                        {{--
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.recruitment.pipeline') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.recruitment.pipeline') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5M9 11.25v1.5M12 9v3.75m3-6v6" /></svg>
                                <span class="side-menu__label">{{ __('Hiring pipeline') }}</span>
                            </a>
                        </li>
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'create'))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.recruitment.schedule-interview') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\HrmsInterviewSchedule::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.recruitment.schedule-interview') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5a2.25 2.25 0 002.25-2.25m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5a2.25 2.25 0 012.25 2.25v7.5" /></svg>
                                <span class="side-menu__label">{{ __('Schedule interview') }}</span>
                            </a>
                        </li>
                        @endif
                        --}}
                        @endif
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_EMPLOYEES', 'read'))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.training') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\HrmsTraining::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.training') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span class="side-menu__label">{{ __('Training') }}</span>
                            </a>
                        </li>
                        {{-- My training — hidden per current scope (page remains registered). --}}
                        {{--
                        @if(\App\Support\HrmsLeaveAccess::authEmployeeId(auth()->user()))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.my-training') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\MyHrmsTraining::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.my-training') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" /></svg>
                                <span class="side-menu__label">{{ __('My training') }}</span>
                            </a>
                        </li>
                        @endif
                        --}}
                        @endif
                        @if(\App\Support\HrmsPerformanceAccess::canAccessTeamPerformance(auth()->user()))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.performance') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\HrmsPerformance::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.performance') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z" /></svg>
                                <span class="side-menu__label">{{ __('Performance') }}</span>
                            </a>
                        </li>
                        {{--
                        <li class="slide {{ request()->routeIs('filament.admin.pages.hrms.onboarding-checklist') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Pages\HrmsOnboardingChecklist::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.hrms.onboarding-checklist') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span class="side-menu__label">{{ __('Onboarding') }}</span>
                            </a>
                        </li>
                        --}}
                        @endif
                    @endif
                </ul>

                <div class="slide-right" id="slide-right"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24" height="24" viewBox="0 0 24 24"><path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z"></path></svg></div>
            </nav>
        </div>

        @auth
            @php
                $sidebarUser = auth()->user();
                $sidebarParts = preg_split('/\s+/', trim((string) ($sidebarUser->name ?? ''))) ?: [];
                $sidebarInitials = '';
                foreach (array_slice($sidebarParts, 0, 2) as $sidebarPart) {
                    $sidebarInitials .= strtoupper(substr($sidebarPart, 0, 1));
                }
                $sidebarInitials = $sidebarInitials !== '' ? $sidebarInitials : 'U';
                $sidebarRoleLabel = $sidebarUser->getRoles()->first()?->roleName ?? __('User');
            @endphp
            <div class="sidebar-footer nvqf-sidebar-footer-row flex w-full min-w-0 shrink-0 items-stretch">
                <div class="nvqf-sidebar-profile-dropdown hs-dropdown ti-dropdown relative z-[104] flex min-w-0 flex-1 flex-col [--placement:top-start] [--strategy:fixed] [--adaptive:none]">
                    <button
                        type="button"
                        id="nvqfSidebarProfileToggle"
                        class="nvqf-sidebar-profile-toggle header-link hs-dropdown-toggle ti-dropdown-toggle w-full border-0 bg-transparent p-0 m-0 text-left rounded-md focus:outline-none"
                        aria-expanded="false"
                        aria-haspopup="menu"
                        aria-label="{{ __('Open account menu') }}">
                        <div class="user-chip">
                            <div class="avatar" aria-hidden="true">{{ $sidebarInitials }}</div>
                            <div class="user-chip-text">
                                <div class="user-name">{{ $sidebarUser->name }}</div>
                                <div class="user-role">{{ $sidebarRoleLabel }}</div>
                            </div>
                        </div>
                    </button>
                    <ul
                        class="main-header-dropdown hs-dropdown-menu ti-dropdown-menu pt-0 overflow-hidden header-profile-dropdown hidden border border-defaultborder dark:border-defaultborder/10 rounded-md shadow-lg nvqf-sidebar-profile-menu min-w-[13rem] max-w-[min(20rem,calc(100vw-6rem))] z-[1060]"
                        aria-labelledby="nvqfSidebarProfileToggle"
                        role="menu">
                        <li>
                            <a class="ti-dropdown-item flex items-center gap-0" href="{{ \App\Filament\Resources\Profiles\Pages\Profile::getUrl() }}">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2">P</span>
                                <span>Profile</span>
                            </a>
                        </li>
                        <li>
                            <a class="ti-dropdown-item flex items-center gap-0" href="{{ \App\Filament\Resources\ChangePassword\Pages\ChangePassword::getUrl() }}">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2">C</span>
                                <span>Change Password</span>
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form action="{{ filament()->getLogoutUrl() }}" method="post" class="inline-block w-full">
                                @csrf
                                <button type="submit" class="ti-dropdown-item flex w-full items-center gap-0 text-left">
                                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2">L</span>
                                    <span>Log Out</span>
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                <div class="nvqf-sidebar-footer-collapse flex shrink-0 items-stretch border-s border-defaultborder dark:border-white/10 bg-[#f1f5f9] dark:bg-slate-900/50">
                    <button
                        type="button"
                        class="sidemenu-toggle nvqf-sidebar-collapse-btn flex w-full min-w-[2.75rem] items-center justify-center px-2 py-2 text-primary hover:bg-black/[0.04] dark:hover:bg-white/[0.06] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-primary/40"
                        title="Show less information"
                        aria-label="Show less information">
                        <i class="ri-arrow-left-double-line nvqf-sidebar-collapse-icon nvqf-sidebar-collapse-icon--expanded text-[1.25rem] leading-none" aria-hidden="true"></i>
                        <i class="ri-arrow-right-double-line nvqf-sidebar-collapse-icon nvqf-sidebar-collapse-icon--collapsed hidden text-[1.25rem] leading-none" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        @endauth
    </div>
</aside>