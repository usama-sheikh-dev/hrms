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
                            <span class="side-menu__label">Dashboard</span>
                            <span class="nav-count">Live</span>
                        </a>
                    </li>

                    @if(auth()->check() && auth()->user()->hasAnyRole(['INST_REG_INST_USER', 'AMS_INST_USER']))
                        <li class="slide {{ request()->routeIs('filament.admin.pages.accreditation-form') ? 'active' : '' }}">
                            <a href="{{ route('filament.admin.pages.accreditation-form') }}"
                               class="side-menu__item {{ request()->routeIs('filament.admin.pages.accreditation-form') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <span class="side-menu__label">Accreditation Form</span>
                            </a>
                        </li>
                    @endif

                    @if(auth()->check() && auth()->user()->hasRole('admin'))
                        <li class="slide__category slide__category--accent-developer"><span class="category-name">Developer</span></li>

                        <li class="slide {{ request()->routeIs('filament.admin.pages.developer.components') ? 'active' : '' }}">
                            <a href="{{ route('filament.admin.pages.developer.components') }}"
                               class="side-menu__item {{ request()->routeIs('filament.admin.pages.developer.components') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="side-menu__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7" />
                                </svg>
                                <span class="side-menu__label">Components</span>
                            </a>
                        </li>

                        <li class="slide__category slide__category--accent-administration"><span class="category-name">Administration</span></li>

                        <li class="slide {{ request()->routeIs('filament.admin.pages.applications') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\Applications\Pages\Applications::getUrl() }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.applications') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                                </svg>
                                <span class="side-menu__label">Applications</span>
                            </a>
                        </li>

                        <li class="slide {{ request()->routeIs('filament.admin.resources.user-management.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.user-management.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.58A13.076 13.076 0 016.982 4.929m3.97 3.97a3 3 0 014.244 4.243M9.28 9.28l-.01.01m5.416 5.416l-.01.01m-2.82-8.31a3 3 0 00-2.82-2.82m11.64 11.64c-.553.867-1.307 1.614-2.218 2.18m-2.22-2.22l3.181 3.181c1.17.402 2.38.641 3.618.675M4.98 4.98l3.181 3.181A12.097 12.097 0 0012 6.93c2.17 0 4.207.576 5.963 1.58M7.5 7.5l-.306-.306m10.612 10.612l-.306-.306M7.5 7.5v-1.5m0 10.5v-1.5" />
                                </svg>
                                <span class="side-menu__label">User Management</span>
                            </a>
                        </li>
                    @endif

                    @php
                        $canHrms = auth()->check() && \App\Support\Hrms::can(auth()->user());
                    @endphp
                    @if($canHrms)
                        <li class="slide__category slide__category--accent-administration"><span class="category-name">{{ __('Human Resources') }}</span></li>

                        <li class="slide {{ request()->routeIs('filament.admin.resources.hrms-departments.*') ? 'active' : '' }}">
                            <a href="{{ \App\Filament\Resources\HrmsDepartments\HrmsDepartmentResource::getUrl('index') }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.hrms-departments.*') ? 'active' : '' }}">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 side-menu__icon" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>
                                <span class="side-menu__label">{{ __('Departments') }}</span>
                            </a>
                        </li>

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
                        @if(auth()->user()->hasRole('admin'))
                            <li>
                                <a class="ti-dropdown-item flex items-center gap-0" href="{{ \App\Filament\Resources\SmtpSetup\Pages\SmtpSetup::getUrl() }}">
                                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary me-2">E</span>
                                    <span>Email Configuration</span>
                                </a>
                            </li>
                        @endif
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