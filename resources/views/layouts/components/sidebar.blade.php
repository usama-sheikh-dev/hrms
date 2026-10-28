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
                                <span class="nav-count">{{ __('Live') }}</span>
                            </a>
                        </li>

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

                        @if(\App\Filament\Pages\MyHrmsHouseRequisition::canAccess())
                            <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_HOUSE_REQUISITION) ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_HOUSE_REQUISITION) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_HOUSE_REQUISITION) ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="house_budget_settings" />
                                    <span class="side-menu__label">{{ __('House Requisition') }}</span>
                                </a>
                            </li>
                        @endif

                        @if(\App\Filament\Resources\HrmsLeaveRequests\HrmsLeaveRequestResource::canViewAny())
                            <li class="slide {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="leave" />
                                    <span class="side-menu__label">{{ __('Leave Management') }}</span>
                                </a>
                            </li>
                        @endif

                        @if(\App\Filament\Pages\MyHrmsMedicalReimbursement::canAccess())
                            <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT) ? 'active' : '' }}">
                                <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_MEDICAL_REIMBURSEMENT) ? 'active' : '' }}">
                                    <x-hrms.sidebar-icon name="medical_budget_settings" />
                                    <span class="side-menu__label">{{ __('Medical Reimbursement') }}</span>
                                </a>
                            </li>
                        @endif
                    @else
                    @php
                        $showOrgNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ORG_UNITS', $sidebarUser);
                        $showEmployeeNav = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_EMPLOYEES', 'read');
                        $showAttendanceNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_ATTENDANCE', $sidebarUser);
                        $showLeaveNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_LEAVE', $sidebarUser);
                        $showJobsNav = $canHrms && \App\Support\HrmsAdPortalAccess::canAccessAdminModuleNav('HRMS_RECRUITMENT', $sidebarUser);
                        $showKnowledgeHubAdmin = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_KNOWLEDGE_HUB', 'read');
                        $showKnowledgeHubSelf = ! $showKnowledgeHubAdmin && \App\Filament\Pages\MyHrmsKnowledgeHub::canAccess();
                        $showReportsNav = $canHrms && \App\Support\Hrms::can($sidebarUser, 'HRMS_REPORTS', 'read');
                        $showSettingsNav = $canHrms && \App\Support\HrmsSettingsNav::userCanSeeAny();

                        $showWorkforceSection = $showEmployeeNav || $showAttendanceNav || $showLeaveNav;
                        $showTalentSection = $showJobsNav || $showKnowledgeHubAdmin || $showKnowledgeHubSelf;
                        $showInsightsSection = $showReportsNav || $showSettingsNav;
                        $reportsNavActive = request()->routeIs('filament.admin.pages.reports*')
                            || \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_SANCTIONED_STRENGTH);
                    @endphp

                    {{-- Overview: Dashboard, Organization --}}
                    <li class="slide__category slide__category--accent-overview"><span class="category-name">{{ __('Overview') }}</span></li>

                    <li class="slide {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                        <a href="{{ \App\Support\HrmsRouting::pageUrl('dashboard') }}" class="side-menu__item {{ request()->routeIs('filament.admin.pages.dashboard') ? 'active' : '' }}">
                            <x-hrms.sidebar-icon name="dashboard" />
                            <span class="side-menu__label">{{ __('Dashboard') }}</span>
                            <span class="nav-count">{{ __('Live') }}</span>
                        </a>
                    </li>

                    @if($showOrgNav)
                        @php
                            $orgNavActive = \App\Support\HrmsOrganogram::sidebarOrganizationIsActive();
                            $orgNavUrl = \App\Support\HrmsOrganogram::organizationIndexUrl();
                        @endphp
                        <li class="slide {{ $orgNavActive ? 'active' : '' }}">
                            <a href="{{ $orgNavUrl }}" class="side-menu__item {{ $orgNavActive ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="organization" />
                                <span class="side-menu__label">{{ __('Organization') }}</span>
                            </a>
                        </li>
                    @endif

                    {{-- Workforce: Employee, Attendance, Employee Records, Leave Management --}}
                    @if($showWorkforceSection)
                        <li class="slide__category slide__category--accent-administration"><span class="category-name">{{ __('Workforce') }}</span></li>

                        @if($showEmployeeNav)
                        <li class="slide {{ request()->routeIs('filament.admin.resources.employee.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_EMPLOYEES) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.employee.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee" />
                                <span class="side-menu__label">{{ __('Employee') }}</span>
                            </a>
                        </li>
                        <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_EMPLOYEE_POOL) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_EMPLOYEE_POOL) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_EMPLOYEE_POOL) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee_pool" />
                                <span class="side-menu__label">{{ __('Admin Pool') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($showAttendanceNav)
                        <li class="slide {{ request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_ATTENDANCES) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.attendances.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="attendance" />
                                <span class="side-menu__label">{{ __('Attendance') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($showEmployeeNav)
                        <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_EMPLOYEE_RECORDS) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_EMPLOYEE_RECORDS) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_EMPLOYEE_RECORDS) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="employee_records" />
                                <span class="side-menu__label">{{ __('Employee Records') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($showLeaveNav)
                        <li class="slide {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.'.\App\Support\HrmsRouting::RESOURCE_LEAVE_REQUESTS.'.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="leave" />
                                <span class="side-menu__label">{{ __('Leave Management') }}</span>
                            </a>
                        </li>
                        @endif
                    @endif

                    {{-- Talent & Learning: Job postings, Knowledge Hub --}}
                    @if($showTalentSection)
                        <li class="slide__category slide__category--accent-talent"><span class="category-name">{{ __('Talent & Learning') }}</span></li>

                        @if($showJobsNav)
                        <li class="slide {{ request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_JOBS) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.jobs.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="jobs" />
                                <span class="side-menu__label">{{ __('Job postings') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($showKnowledgeHubAdmin)
                        <li class="slide {{ request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::resourceIndexUrl(\App\Support\HrmsRouting::RESOURCE_KNOWLEDGE_HUB) }}" class="side-menu__item {{ request()->routeIs('filament.admin.resources.knowledge-hub.*') ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="knowledge_hub" />
                                <span class="side-menu__label">{{ __('Knowledge Hub') }}</span>
                            </a>
                        </li>
                        @elseif($showKnowledgeHubSelf)
                        <li class="slide {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) }}" class="side-menu__item {{ \App\Support\HrmsRouting::routeIsFilamentPage(\App\Support\HrmsRouting::PAGE_MY_KNOWLEDGE_HUB) ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="knowledge_hub" />
                                <span class="side-menu__label">{{ __('Knowledge Hub') }}</span>
                            </a>
                        </li>
                        @endif
                    @endif

                    {{-- Insights & Tools: Reports, Settings --}}
                    @if($showInsightsSection)
                        <li class="slide__category slide__category--accent-analytics"><span class="category-name">{{ __('Insights & Tools') }}</span></li>

                        @if($showReportsNav)
                        <li class="slide {{ $reportsNavActive ? 'active' : '' }}">
                            <a href="{{ \App\Support\HrmsRouting::pageUrl(\App\Support\HrmsRouting::PAGE_REPORTS) }}" class="side-menu__item {{ $reportsNavActive ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="reports" />
                                <span class="side-menu__label">{{ __('Reports') }}</span>
                            </a>
                        </li>
                        @endif

                        @if($showSettingsNav)
                        @php
                            $settingsMenuOpen = \App\Support\HrmsSettingsNav::sidebarMenuIsOpen();
                        @endphp
                        <li class="slide has-sub {{ $settingsMenuOpen ? 'open active' : '' }}">
                            <a href="javascript:void(0);" class="side-menu__item {{ $settingsMenuOpen ? 'active' : '' }}">
                                <x-hrms.sidebar-icon name="settings" />
                                <span class="side-menu__label">{{ __('Settings') }}</span>
                                <i class="fe fe-chevron-right side-menu__angle" aria-hidden="true"></i>
                            </a>
                            <ul class="slide-menu child1" @if($settingsMenuOpen) style="display: block;" @endif>
                                @foreach(\App\Support\HrmsSettingsNav::items() as $settingsItem)
                                    @if(\App\Support\Hrms::can(auth()->user(), $settingsItem['permission'], 'read'))
                                        @php
                                            $settingsIsPage = ($settingsItem['kind'] ?? 'resource') === 'page';
                                            $settingsActive = \App\Support\HrmsSettingsNav::sidebarItemIsActive($settingsItem);
                                            $settingsUrl = $settingsIsPage
                                                ? \App\Support\HrmsRouting::pageUrl($settingsItem['slug'])
                                                : \App\Support\HrmsRouting::resourceIndexUrl($settingsItem['slug']);
                                            $settingsLabel = __($settingsItem['label']);
                                        @endphp
                                        <li class="slide {{ $settingsActive ? 'active' : '' }}">
                                            <a href="{{ $settingsUrl }}" class="side-menu__item {{ $settingsActive ? 'active' : '' }}" aria-label="{{ $settingsLabel }}">{{ $settingsLabel }}</a>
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
                <div
                    class="nvqf-sidebar-profile-dropdown relative z-[104] flex min-w-0 flex-1 flex-col"
                    x-data="{
                        open: false,
                        docHandler: null,
                        toggle(event) {
                            event.preventDefault();
                            event.stopPropagation();
                            if (this.open) {
                                this.close();
                                return;
                            }
                            this.openMenu();
                        },
                        openMenu() {
                            const btn = this.$refs.profileToggle;
                            const menu = this.$refs.profileMenu;
                            if (! btn || ! menu) return;

                            if (menu.parentElement !== document.body) {
                                document.body.appendChild(menu);
                            }

                            const rect = btn.getBoundingClientRect();
                            const width = 224;
                            let left = rect.left;
                            if (left + width > window.innerWidth - 8) {
                                left = Math.max(8, window.innerWidth - width - 8);
                            }

                            menu.style.cssText = [
                                'position:fixed',
                                'left:' + left + 'px',
                                'bottom:' + Math.max(8, window.innerHeight - rect.top + 6) + 'px',
                                'top:auto',
                                'right:auto',
                                'width:' + width + 'px',
                                'z-index:1080',
                                'display:block',
                                'opacity:1',
                                'visibility:visible',
                                'margin:0',
                                'height:auto',
                            ].join(';');

                            this.open = true;
                            btn.setAttribute('aria-expanded', 'true');

                            queueMicrotask(() => {
                                this.docHandler = (ev) => {
                                    if (btn.contains(ev.target) || menu.contains(ev.target)) {
                                        return;
                                    }
                                    this.close();
                                };
                                document.addEventListener('click', this.docHandler, true);
                            });
                        },
                        close() {
                            this.open = false;
                            const btn = this.$refs.profileToggle;
                            const menu = this.$refs.profileMenu;
                            if (btn) btn.setAttribute('aria-expanded', 'false');
                            if (menu) {
                                menu.style.display = 'none';
                                menu.style.visibility = 'hidden';
                            }
                            if (this.docHandler) {
                                document.removeEventListener('click', this.docHandler, true);
                                this.docHandler = null;
                            }
                        }
                    }"
                    @keydown.escape.window="close()"
                >
                    <button
                        type="button"
                        id="nvqfSidebarProfileToggle"
                        x-ref="profileToggle"
                        class="nvqf-sidebar-profile-toggle header-link w-full border-0 bg-transparent p-0 m-0 text-left rounded-md focus:outline-none"
                        @click="toggle($event)"
                        aria-expanded="false"
                        aria-haspopup="menu"
                        aria-controls="nvqfSidebarProfileMenu"
                        aria-label="{{ __('Open account menu') }}">
                        <div class="user-chip">
                            <div class="avatar" aria-hidden="true">{{ $sidebarInitials }}</div>
                            <div class="user-chip-text">
                                <div class="user-name">{{ $sidebarUser->name }}</div>
                                <div class="user-role">{{ $sidebarRoleLabel }}</div>
                            </div>
                        </div>
                    </button>
                    @include('layouts.components.profile-dropdown-menu', [
                        'idPrefix' => 'sidebar',
                        'ariaLabelledBy' => 'nvqfSidebarProfileToggle',
                        'menuId' => 'nvqfSidebarProfileMenu',
                        'alpineControlled' => true,
                        'menuClass' => 'nvqf-sidebar-profile-menu',
                    ])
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
