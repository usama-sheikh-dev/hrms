<div>
    @php
        $institute = $this->institute;
        $userRole = Auth::user()->roles->first()?->name ?? 'user';
    @endphp

    <!-- Start::app-content -->
    <div class="main-content app-content">
        <div class="container-fluid">

            <!-- Page Header -->
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-4">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ url('/institutes') }}">Institutes</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Profile</li>
                        </ol>
                    </nav>
                    <h1 class="page-title font-medium text-lg mb-0">
                        Institute Profile - {{ $institute->institute_name ?? 'N/A' }}
                    </h1>
                </div>
            </div>
            <!-- Page Header Close -->

            @if($institute)
                <!-- Profile Navigation Tabs -->
                <div class="box mb-4">
                    <div class="box-body">
                        <ul class="nav nav-pills mb-3" role="tablist">
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/' . $institute->institute_id) ? 'active' : '' }}">
                                    <i class="ti ti-info-circle me-2"></i>Basic Info
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/building/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/building/*') ? 'active' : '' }}">
                                    <i class="ti ti-building me-2"></i>Building/Facilities
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/legal/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/legal/*') ? 'active' : '' }}">
                                    <i class="ti ti-file-certificate me-2"></i>Legal & Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/lease/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/lease/*') ? 'active' : '' }}">
                                    <i class="ti ti-file-contract me-2"></i>Lease & Ownership
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/bank/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/bank/*') ? 'active' : '' }}">
                                    <i class="ti ti-building-bank me-2"></i>Bank Account
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/tax/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/tax/*') ? 'active' : '' }}">
                                    <i class="ti ti-receipt me-2"></i>Tax Registration
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/affidavit/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/affidavit/*') ? 'active' : '' }}">
                                    <i class="ti ti-file-check me-2"></i>Affidavit & Compliance
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/trades/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/trades/*') ? 'active' : '' }}">
                                    <i class="ti ti-briefcase me-2"></i>Trades
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/classrooms/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/classrooms/*') ? 'active' : '' }}">
                                    <i class="ti ti-school me-2"></i>Classrooms
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/labs/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/labs/*') ? 'active' : '' }}">
                                    <i class="ti ti-flask me-2"></i>Labs
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/faculty/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/faculty/*') ? 'active' : '' }}">
                                    <i class="ti ti-users me-2"></i>Faculty
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/principal/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/principal/*') ? 'active' : '' }}">
                                    <i class="ti ti-user-star me-2"></i>Principal
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/staff/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/staff/*') ? 'active' : '' }}">
                                    <i class="ti ti-user-cog me-2"></i>Admin Staff
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/tooldetails/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/tooldetails/*') ? 'active' : '' }}">
                                    <i class="ti ti-tools me-2"></i>Tools
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/health/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/health/*') ? 'active' : '' }}">
                                    <i class="ti ti-heart me-2"></i>Health & Safety
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/cctv/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/cctv/*') ? 'active' : '' }}">
                                    <i class="ti ti-video me-2"></i>CCTV
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/biometric/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/biometric/*') ? 'active' : '' }}">
                                    <i class="ti ti-fingerprint me-2"></i>Biometric
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ url('/institutes/profile/pwd/' . $institute->institute_id) }}" 
                                   class="nav-link {{ request()->is('institutes/profile/pwd/*') ? 'active' : '' }}">
                                    <i class="ti ti-wheelchair me-2"></i>PWD Facilities
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Basic Information -->
                <div class="grid grid-cols-12 gap-6">
                    <div class="col-span-12">
                        <div class="box">
                            <div class="box-header">
                                <h5 class="box-title">Basic Information</h5>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-12 gap-4">
                                    <div class="col-span-12 md:col-span-6">
                                        <p><strong>Institute Name:</strong> {{ $institute->institute_name ?? 'N/A' }}</p>
                                        <p><strong>Institute ID:</strong> {{ $institute->institute_id ?? 'N/A' }}</p>
                                        <p><strong>Stream:</strong> {{ $institute->institute_stream ?? 'N/A' }}</p>
                                    </div>
                                    <div class="col-span-12 md:col-span-6">
                                        <p><strong>Contact Person:</strong> {{ $institute->focal_person_name ?? 'N/A' }}</p>
                                        <p><strong>Mobile:</strong> {{ $institute->focal_person_mobile ?? 'N/A' }}</p>
                                        <p><strong>Email:</strong> {{ $institute->focal_person_email ?? 'N/A' }}</p>
                                        <p><strong>Status:</strong> 
                                            @if($institute->approve == 1)
                                                <span class="badge bg-success">Approved</span>
                                            @else
                                                <span class="badge bg-warning">Pending</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="alert alert-danger">
                    <strong>Error:</strong> Institute not found.
                </div>
            @endif

        </div>
    </div>
    <!-- End::app-content -->
</div>

