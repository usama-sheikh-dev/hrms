@php
    $sidebarBadgeLogo = file_exists(public_path('images/navttclogo.png'))
        ? asset('images/navttclogo.png')
        : asset('images/navttcfavicon.png');
@endphp

<aside class="app-sidebar nvqf-sidebar" id="sidebar">
    <div class="main-sidebar-header sidebar-brand-header">
        <a href="{{ \App\Support\HrmsRouting::pageUrl('dashboard') }}" class="header-logo sidebar-brand-header__link block w-full no-underline text-inherit transition-opacity hover:opacity-[0.98]">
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
                    @php
                        $sidebarUser = auth()->user();
                        $canHrms = $sidebarUser && \App\Support\Hrms::can($sidebarUser);
                        $isEssOnly = $sidebarUser && \App\Support\Hrms::isEssOnlyUser($sidebarUser);
                    @endphp

                    @if($isEssOnly)
                        <li class="slide__category slide__category--ess"><span class="category-name">{{ __('Self-service') }}</span></li>

                        <li class="slide {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl('dashboard') }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="dashboard" />
                                <span class="side-menu__label">{{ __('Dashboard') }}</span>
                            </a>
                        </li>

                        @if(\App\Filament\Pages\MyHrmsLeave::canAccess())
                            <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS) ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_LEAVE_REQUESTS) ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="leave" />
                                    <span class="side-menu__label">{{ __('Leave') }}</span>
                                </a>
                            </li>
                        @endif

                        @if(\App\Filament\Pages\MyHrmsAttendance::canAccess())
                            <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE) ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_ATTENDANCE) ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="attendance" />
                                    <span class="side-menu__label">{{ __('Attendance') }}</span>
                                </a>
                            </li>
                        @endif

                        @if(\App\Filament\Pages\MyHrmsKnowledgeHub::canAccess())
                            <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="knowledge_hub" />
                                    <span class="side-menu__label">{{ __('Knowledge Hub') }}</span>
                                </a>
                            </li>
                        @endif
                    @else
                    <li class="slide__category slide__category--accent-overview"><span class="category-name">{{ __('Overview') }}</span></li>

                    <li class="slide {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                        <a href="{{ \App\Support\HrmsRouting::pageUrl('dashboard') }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                            <x-hrms.sidebar-icon name="dashboard" />
                            <span class="side-menu__label">{{ __('Dashboard') }}</span>
                        </a>
                    </li>

                    @if($canHrms)
                        @php
                            $isAdPortalUser = \App\Support\HrmsAdPortalAccess::isAssistantDirector($sidebarUser);
                        @endphp

                        @if(\App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ORG_UNITS', $sidebarUser))
                        @php
                            $orgMenuOpen = \App\Support\HrmsOrganogram::sidebarOrganizationMenuIsOpen();
                        @endphp
                        <li class="slide has-sub {{ $orgMenuOpen ? 'open' : '' }}" @if($orgMenuOpen) data-nvqf-keep-open="1" @endif data-nvqf-org-menu="1">
                            <a href="javascript:void(0);" class="side-menu__item {{ $orgMenuOpen ? 'active' : '' }}" aria-expanded="{{ $orgMenuOpen ? 'true' : 'false' }}">
                                <x-hrms.sidebar-icon name="organization" />
                                <span class="side-menu__label">{{ __('Organization') }}</span>
                                <i class="ri-arrow-right-s-line side-menu__angle" aria-hidden="true"></i>
                            </a>
                            <ul class="slide-menu child1" @if($orgMenuOpen) style="display: block;" @endif>
                                @foreach(\App\Support\HrmsOrganogram::sidebarLevels() as $orgLevel)
                                    @php
                                        $orgActive = \App\Support\HrmsOrganogram::routeIsActiveLevel($orgLevel);
                                        $orgUrl = \App\Support\HrmsOrganogram::sidebarUrlForLevel($orgLevel);
                                    @endphp
                                    <li class="slide {{ $orgActive ? 'active' : '' }}">
                                        <a href="{{ $orgUrl }}" class="side-menu__item {{ $orgActive ? 'active' : '' }}">
                                            <x-hrms.sidebar-icon :name="$orgLevel" />
                                            <span class="side-menu__label">{{ __( \App\Support\HrmsOrganogram::LEVEL_LABELS[$orgLevel] ?? $orgLevel) }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                        @endif

                        @if(\App\Support\Hrms::can($sidebarUser, 'HRMS_EMPLOYEES', 'read'))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.employee.*') && ! in_array(request()->query('focus'), ['house_requisition', 'medical_reimbursement'], true) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.employee.*') && ! in_array(request()->query('focus'), ['house_requisition', 'medical_reimbursement'], true) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee" />
                                <span class="side-menu__label">{{ __('Employee') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($isAdPortalUser && \App\Support\HrmsAdPortalAccess::canManageHouseRequisition($sidebarUser))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'house_requisition' ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES) }}?focus=house_requisition" class="side-menu__item {{ request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'house_requisition' ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee" />
                                <span class="side-menu__label">{{ __('House Requisition') }}</span>
                            </a>
                        </li>
                        @endif
                        @if($isAdPortalUser && \App\Support\HrmsAdPortalAccess::canManageMedicalReimbursement($sidebarUser))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'medical_reimbursement' ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES) }}?focus=medical_reimbursement" class="side-menu__item {{ request()->routeIs('filament.admin.resources.employee.*') && request()->query('focus') === 'medical_reimbursement' ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee" />
                                <span class="side-menu__label">{{ __('Medical Reimbursement') }}</span>
                            </a>
                        </li>
                        @endif

                        @if(\App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ATTENDANCE', $sidebarUser))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_ATTENDANCES) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="attendance" />
                                <span class="side-menu__label">{{ __('Attendance') }}</span>
                            </a>
                        </li>
                        @endif
                        @if(\App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_LEAVE', $sidebarUser))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="leave" />
                                <span class="side-menu__label">{{ __('Leave Management') }}</span>
                            </a>
                        </li>
                        @endif
                        @if(\App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_RECRUITMENT', $sidebarUser))
                        <li class="slide {{ request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_JOBS) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="jobs" />
                                <span class="side-menu__label">{{ __('Job postings') }}</span>
                            </a>
                        </li>
                        @endif
                        @if(
                            ! $isEssOnly
                            && \App\Support\Hrms::can(auth()->user(), 'HRMS_KNOWLEDGE_HUB', 'read')
                        )
                        <li class="slide {{ request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_KNOWLEDGE_HUB) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="knowledge_hub" />
                                <span class="side-menu__label">{{ __('Knowledge Hub') }}</span>
                            </a>
                        </li>
                        @elseif(\App\Filament\Pages\MyHrmsKnowledgeHub::canAccess())
                        <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="knowledge_hub" />
                                <span class="side-menu__label">{{ __('Knowledge Hub') }}</span>
                            </a>
                        </li>
                        @endif
                        @if(\App\Filament\Pages\HrmsSanctionedStrength::canAccess())
                        <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="sanctioned_strength" />
                                <span class="side-menu__label">{{ __('Sanctioned Strength') }}</span>
                            </a>
                        </li>
                        @endif
                        @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_REPORTS', 'read'))
                        @php
                            $currentPath = trim(request()->path(), '/');
                            $reportsIndexUrl = \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_REPORTS);
                            $reportsActive = $currentPath === 'admin/reports'
                                || $currentPath === 'admin/'.\App\Support\HrmsRouting::PAGE_REPORTS
                                || str_starts_with($currentPath, 'admin/reports/');
                        @endphp
                        <li class="slide {{ $reportsActive ? 'active' : '' }}">
                            <a href="{{ $reportsIndexUrl }}" class="side-menu__item {{ $reportsActive ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="reports" />
                                <span class="side-menu__label">{{ __('Reports') }}</span>
                            </a>
                        </li>
                        @endif

                        @if(\App\Support\HrmsSettingsNav::userCanSeeAny())
                        @php
                            $settingsMenuOpen = \App\Support\HrmsSettingsNav::sidebarMenuIsOpen();
                        @endphp
                        <li class="slide has-sub {{ $settingsMenuOpen ? 'open' : '' }}">
                            <a href="javascript:void(0);" class="side-menu__item {{ $settingsMenuOpen ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="settings" />
                                <span class="side-menu__label">{{ __('Settings') }}</span>
                                <i class="ri-arrow-right-s-line side-menu__angle" aria-hidden="true"></i>
                            </a>
                            <ul class="slide-menu child1">
                                @foreach(\App\Support\HrmsSettingsNav::items() as $settingsItem)
                                    @if(\App\Support\Hrms::can(auth()->user(), $settingsItem['permission'], 'read'))
                                        @php
                                            $settingsIsPage = ($settingsItem['kind'] ?? 'resource') === 'page';
                                            $settingsActive = $settingsIsPage
                                                ? \App\Support\HrmsRouting::routeIsFilamentPage($settingsItem['slug'])
                                                : \App\Support\HrmsRouting::routeIsFilamentResource($settingsItem['slug']);
                                            $settingsUrl = $settingsIsPage
                                                ? \App\Support\HrmsRouting::pageUrl($settingsItem['slug'])
                                                : \App\Support\HrmsRouting::resourceIndexUrl($settingsItem['slug']);
                                        @endphp
                                        <li class="slide {{ $settingsActive ? 'active' : '' }}">
                                            <a href="{{ $settingsUrl }}" class="side-menu__item {{ $settingsActive ? 'active' : '' }}">
                                                <x-hrms.sidebar-icon :name="$settingsItem['icon']" />
                                                <span class="side-menu__label">{{ __($settingsItem['label']) }}</span>
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </li>
                        @endif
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