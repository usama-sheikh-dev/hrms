<style>
    .page {
        min-height: 95vh !important;
    }
</style>
<div>
<x-reusable-loading-modal defaultMessage="Updating profile..." />
<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
            <div>
                <nav>
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Profile</li>
                    </ol>
                </nav>
                <!-- <h1 class="page-title font-medium text-lg mb-0">Profile</h1> -->
            </div>
        </div>
        <!-- Page Header Close -->

        <!-- Alert Messages -->
        <x-alert 
            type="{{ $alertType ?? '' }}" 
            message="{{ $alertMessage ?? '' }}" 
            :dismissible="true"
            :autoDismiss="true"
        />

        <!-- Start:: row-1 -->
        <div class="grid grid-cols-12 gap-x-6">
            <div class="xl:col-span-12 col-span-12">
                <div class="box profile-card">
                    <div class="profile-banner-img relative flex items-center justify-center bg-gray-50 dark:bg-gray-800/50" style="min-height: 226px;">
                        <div class="flex items-center justify-center">
                            <img src="{{ asset('images/navttclogo.png') }}" alt="NAVTTC Logo" class="h-24 w-auto object-contain opacity-90">
                        </div>
                    </div>
                    <div class="box-body pb-0 relative">
                        <div class="grid grid-cols-12 sm:gap-x-6 profile-content">
                            <!-- Left Sidebar - Profile Info -->
                            <div class="xl:col-span-4 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10">
                                        <div class="text-center" wire:key="profile-picture-wrapper-{{ $existingProfilePicture ?? 'none' }}">
                                            <input type="file" id="avatar-profile-picture-input" accept="image/jpeg,image/jpg,image/png,image/webp" class="hidden" aria-hidden="true">
                                            <button type="button" onclick="document.getElementById('avatar-profile-picture-input').click()" class="relative inline-block focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 rounded-full" aria-label="Change profile picture">
                                                @if($existingProfilePicture)
                                                    <span class="avatar avatar-xxl avatar-rounded">
                                                        <img src="{{ asset('storage/' . $existingProfilePicture) }}" alt="Profile Picture" id="sidebar-profile-picture" wire:key="sidebar-pic-img-{{ $existingProfilePicture }}" class="object-contain w-full h-full" onerror="this.onerror=null; this.src='{{asset('build/assets/images/faces/11.jpg')}}';">
                                                    </span>
                                                @else
                                                    <span class="avatar avatar-xxl avatar-rounded">
                                                        <img src="{{asset('build/assets/images/faces/11.jpg')}}" alt="Default Profile" id="sidebar-profile-picture" wire:key="sidebar-pic-default" class="object-contain w-full h-full">
                                                    </span>
                                                @endif
                                                <span class="absolute bottom-0 right-0 flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-white shadow ring-2 ring-white dark:ring-defaultborder" title="Change profile picture">
                                                    <i class="ri-camera-line text-base"></i>
                                                </span>
                                            </button>
                                            <h5 class="font-semibold mb-1" id="sidebar-profile-name">{{ $name ?? Auth::user()->name ?? 'User' }}</h5>
                                            <span class="block font-medium text-textmuted dark:text-textmuted/50 mb-2" id="sidebar-profile-username">{{ Auth::user()->username ?? '' }}</span>
                                            <p class="text-xs mb-0 text-textmuted dark:text-textmuted/50">
                                                <span><i class="ri-mail-line me-1 align-middle"></i><span id="sidebar-profile-email">{{ $email ?? Auth::user()->email ?? '' }}</span></span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="p-4 pb-1 flex flex-wrap justify-between">
                                        <div class="font-medium text-[15px] text-defaulttextcolor dark:text-white">
                                            Basic Info :
                                        </div>
                                    </div>
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10 p-0">
                                        <ul class="ti-list-group list-group-flush !border-0">
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div><span class="font-medium me-2">Institute User Name :</span><span class="text-textmuted dark:text-textmuted/50" id="sidebar-info-name">{{ $name ?? Auth::user()->name ?? 'N/A' }}</span></div>
                                            </li>
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div><span class="font-medium me-2">Institute User Username :</span><span class="text-textmuted dark:text-textmuted/50" id="sidebar-info-username">{{ Auth::user()->username ?? 'N/A' }}</span></div>
                                            </li>
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div><span class="font-medium me-2">Institute User Email :</span><span class="text-textmuted dark:text-textmuted/50" id="sidebar-info-email">{{ $email ?? Auth::user()->email ?? 'N/A' }}</span></div>
                                            </li>
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div><span class="font-medium me-2">User Type :</span><span class="text-textmuted dark:text-textmuted/50" id="sidebar-info-user-type">{{ $userTypeDisplay ?? 'N/A' }}</span></div>
                                            </li>
                                            @if($institute)
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">Institute Name :</span><span class="text-textmuted dark:text-textmuted/50">{{ Str::limit($institute->instituteName ?? 'N/A', 25) }}</span></div>
                                                </li>
                                            @endif
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div><span class="font-medium me-2">Account Status :</span>
                                                    @php
                                                        // Get approve value from Livewire component property
                                                        // Use the component's approve property directly
                                                        $approveValue = $this->approve ?? 0;
                                                        $isApproved = (int)$approveValue === 1;
                                                    @endphp
                                                    <span class="badge {{ $isApproved ? 'bg-success' : 'bg-warning' }}" id="sidebar-info-status">
                                                        {{ $isApproved ? 'Approved' : 'Pending' }}
                                                    </span>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Content - Tabs -->
                            <div class="xl:col-span-8 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body">
                                        <ul class="nav nav-tabs tab-style-6 mb-3 p-0 flex bg-white dark:bg-bodybg flex-wrap" id="myTab" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link w-full text-start rounded-md active" data-hs-tab="#profile-about-tab-pane" type="button" role="tab">About</button>
                                            </li>
                                            @if($institute)
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link w-full text-start rounded-md" data-hs-tab="#edit-institute-basic-info-tab-pane" type="button" role="tab">Edit Principal Info</button>
                                                </li>
                                            @endif
                                            @if($allStepsComplete && class_exists(\App\Filament\Resources\InstituteRegistration\Pages\ApplicationDetails::class))
                                                <li class="nav-item" role="presentation">
                                                    <a href="{{ \App\Filament\Resources\InstituteRegistration\Pages\ApplicationDetails::getUrl() }}" class="nav-link w-full text-start rounded-md">
                                                        <i class="ti ti-file-text me-2"></i>View Application
                                                    </a>
                                                </li>
                                            @endif
                                        </ul>
                                        <div class="tab-content" id="profile-tabs">
                                            <!-- About Tab -->
                                            <div class="tab-pane show active p-0 border-0" id="profile-about-tab-pane" role="tabpanel">
                                                <ul class="ti-list-group list-group-flush border rounded-3">
                                                    <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3"><span class="me-1">&#10024;</span>About Info</span>
                                                        <p class="text-textmuted dark:text-textmuted/50 mb-2">
                                                            Welcome to your profile page. Here you can view and manage your account information.
                                                        </p>
                                                    </li>
                                                    
                                                    @if($institute)
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Institute Overview</span>
                                                            <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                            <i class="ri-building-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Institute Name</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $institute->instituteName ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                @if($institute->PostalAddress)
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <div class="flex items-start gap-3">
                                                                            <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 flex-shrink-0">
                                                                                <i class="ri-map-pin-line align-middle text-[15px]"></i>
                                                                            </span>
                                                                            <div>
                                                                                <span class="font-medium text-defaulttextcolor block text-sm mb-1">Address</span>
                                                                                <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ Str::limit($institute->PostalAddress, 40) }}</span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                                @if($institute->head_of_institute_name)
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <div class="flex items-start gap-3">
                                                                            <span class="avatar avatar-sm avatar-rounded !text-secondary p-1 bg-secondary/10 flex-shrink-0">
                                                                                <i class="ri-user-star-line align-middle text-[15px]"></i>
                                                                            </span>
                                                                            <div>
                                                                                <span class="font-medium text-defaulttextcolor block text-sm mb-1">Head of Institute</span>
                                                                                <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $institute->head_of_institute_name ?? 'N/A' }}</span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                                @if($institute->head_of_institute_mobile)
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <div class="flex items-start gap-3">
                                                                            <span class="avatar avatar-sm avatar-rounded !text-info p-1 bg-info/10 flex-shrink-0">
                                                                                <i class="ri-phone-line align-middle text-[15px]"></i>
                                                                            </span>
                                                                            <div>
                                                                                <span class="font-medium text-defaulttextcolor block text-sm mb-1">Head Mobile</span>
                                                                                <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $institute->head_of_institute_mobile ?? 'N/A' }}</span>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif
                                                            </div>
                                                        </li>
                                                    @endif
                                                    
                                                    <!-- <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3">Contact Info</span>
                                                        <div class="text-textmuted dark:text-textmuted/50">
                                                            <p class="mb-3">
                                                                <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 me-2">
                                                                    <i class="ri-mail-line align-middle text-[15px]"></i>
                                                                </span>
                                                                <span class="font-medium text-defaulttextcolor">Email : </span> {{ Auth::user()->email ?? 'N/A' }}
                                                            </p>
                                                            <p class="mb-0">
                                                                <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 me-2">
                                                                    <i class="ri-user-line align-middle text-[15px]"></i>
                                                                </span>
                                                                <span class="font-medium text-defaulttextcolor">Username : </span> {{ Auth::user()->username ?? 'N/A' }}
                                                            </p>
                                                        </div>
                                                    </li> -->

                                                    @if($isConvenor && $hasConvenorInfo)
                                                    {{-- Convenor Basic Information --}}
                                                    <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3">Convenor Information</span>
                                                        <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                            @if($phone)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                            <i class="ri-phone-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Mobile Number</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $phone ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($aboutJobTypeName)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 flex-shrink-0">
                                                                            <i class="ri-briefcase-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Employment Type</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $aboutJobTypeName ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($aboutDesignationName)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint2color p-1 bg-primarytint2color/10 flex-shrink-0">
                                                                            <i class="ri-user-star-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Designation</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $aboutDesignationName ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($aboutWingDisplay)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 flex-shrink-0">
                                                                            <i class="ri-building-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Wing/Section</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $aboutWingDisplay ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                    @endif

                                                    @if($isAssessor && $hasAssessorInfo)
                                                    {{-- Assessor Basic Information --}}
                                                    <li class="ti-list-group-item p-4">
                                                        <span class="font-medium text-[15px] block mb-3">Assessor Information</span>
                                                        <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                            @if($assessor_cnic)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                            <i class="ri-id-card-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">CNIC</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_cnic ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessor_mobile)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 flex-shrink-0">
                                                                            <i class="ri-phone-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Mobile Number</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_mobile ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessor_dob)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint2color p-1 bg-primarytint2color/10 flex-shrink-0">
                                                                            <i class="ri-calendar-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Date of Birth</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ \Carbon\Carbon::parse($assessor_dob)->format('d M Y') ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($gender)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 flex-shrink-0">
                                                                            <i class="ri-user-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Gender</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ ucfirst($gender) ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessorFatherName)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-secondary p-1 bg-secondary/10 flex-shrink-0">
                                                                            <i class="ri-user-settings-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Father's/Husband's Name</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessorFatherName ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessorDesignation)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-info p-1 bg-info/10 flex-shrink-0">
                                                                            <i class="ri-user-star-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Designation</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessorDesignation ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($experience_duration !== null)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-warning p-1 bg-warning/10 flex-shrink-0">
                                                                            <i class="ri-time-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Experience Duration</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $experience_duration ?? 0 }} years</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($permanent_address)
                                                                <div class="xl:col-span-12 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-success p-1 bg-success/10 flex-shrink-0">
                                                                            <i class="ri-map-pin-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Permanent Address</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ Str::limit($permanent_address, 60) }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($present_address)
                                                                <div class="xl:col-span-12 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-success p-1 bg-success/10 flex-shrink-0">
                                                                            <i class="ri-map-pin-2-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Present Address</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ Str::limit($present_address, 60) }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessor_qualification)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                            <i class="ri-graduation-cap-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Highest Qualification</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_qualification ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($professional_qualification)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 flex-shrink-0">
                                                                            <i class="ri-award-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Professional Qualification</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $professional_qualification ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($aboutTradeExpert1Name)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-warning p-1 bg-warning/10 flex-shrink-0">
                                                                            <i class="ri-tools-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Trade Expertise 1</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $aboutTradeExpert1Name ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($aboutTradeExpert2Name)
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-warning p-1 bg-warning/10 flex-shrink-0">
                                                                            <i class="ri-tools-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Trade Expertise 2</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $aboutTradeExpert2Name ?? 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            @endif
                                                            @if($assessor_bank_name || $assessor_account_no || $assessor_account_title)
                                                                <div class="xl:col-span-12 col-span-12">
                                                                    <span class="font-medium text-[15px] block mb-3">Bank Details</span>
                                                                    <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                                        @if($assessor_bank_name)
                                                                            <div class="xl:col-span-4 col-span-12">
                                                                                <div class="flex items-start gap-3">
                                                                                    <span class="avatar avatar-sm avatar-rounded !text-info p-1 bg-info/10 flex-shrink-0">
                                                                                        <i class="ri-bank-line align-middle text-[15px]"></i>
                                                                                    </span>
                                                                                    <div>
                                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1">Bank Name</span>
                                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_bank_name ?? 'N/A' }}</span>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                        @if($assessor_account_no)
                                                                            <div class="xl:col-span-4 col-span-12">
                                                                                <div class="flex items-start gap-3">
                                                                                    <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 flex-shrink-0">
                                                                                        <i class="ri-file-list-3-line align-middle text-[15px]"></i>
                                                                                    </span>
                                                                                    <div>
                                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1">Account Number</span>
                                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_account_no ?? 'N/A' }}</span>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                        @if($assessor_account_title)
                                                                            <div class="xl:col-span-4 col-span-12">
                                                                                <div class="flex items-start gap-3">
                                                                                    <span class="avatar avatar-sm avatar-rounded !text-primarytint2color p-1 bg-primarytint2color/10 flex-shrink-0">
                                                                                        <i class="ri-user-line align-middle text-[15px]"></i>
                                                                                    </span>
                                                                                    <div>
                                                                                        <span class="font-medium text-defaulttextcolor block text-sm mb-1">Account Title</span>
                                                                                        <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $assessor_account_title ?? 'N/A' }}</span>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </li>
                                                    @endif
                                                    
                                                    @if($institute && ($institute->principalName || $institute->email || $institute->principalPhone))
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Principal Details</span>
                                                            <div class="text-textmuted dark:text-textmuted/50">
                                                                @if($institute->principalName)
                                                                    <p class="mb-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 me-2">
                                                                            <i class="ri-user-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <span class="font-medium text-defaulttextcolor">Name : </span> {{ $institute->principalName }}
                                                                    </p>
                                                                @endif
                                                                @if($institute->email)
                                                                    <p class="mb-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint1color p-1 bg-primarytint1color/10 me-2">
                                                                            <i class="ri-mail-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <span class="font-medium text-defaulttextcolor">Email : </span> {{ $institute->email }}
                                                                    </p>
                                                                @endif
                                                                @if($institute->principalPhone)
                                                                    <p class="mb-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint2color p-1 bg-primarytint2color/10 me-2">
                                                                            <i class="ri-phone-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <span class="font-medium text-defaulttextcolor">Mobile : </span> {{ $institute->principalPhone }}
                                                                    </p>
                                                                @endif
                                                                @if($institute->phone)
                                                                    <p class="mb-0">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 me-2">
                                                                            <i class="ri-phone-fill align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <span class="font-medium text-defaulttextcolor">Phone : </span> {{ $institute->phone }}
                                                                    </p>
                                                                @endif
                                                            </div>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </div>

                                            <!-- Edit Profile Modal (opened from avatar icon) -->
                                            <div id="edit-profile-modal" class="hidden fixed inset-0 z-[100] overflow-y-auto" aria-hidden="true">
                                                <div class="fixed inset-0 bg-black/50" onclick="closeEditProfileModal()" aria-hidden="true"></div>
                                                <div class="flex min-h-full items-center justify-center p-4">
                                                    <div class="relative w-full max-w-2xl rounded-lg bg-white dark:bg-bodybg shadow-xl max-h-[90vh] overflow-hidden flex flex-col">
                                                        <div class="flex items-center justify-between border-b border-defaultborder dark:border-defaultborder/10 px-4 py-3">
                                                            <h5 class="font-semibold text-lg">Edit Profile</h5>
                                                            <button type="button" onclick="closeEditProfileModal()" class="ti-btn ti-btn-ghost ti-btn-sm rounded-full p-1" aria-label="Close"><i class="ri-close-line text-xl"></i></button>
                                                        </div>
                                                        <div class="overflow-y-auto p-4" x-data="profileFormSaveState()">
                                                {{--
                                                    Save is handled via JS (uploads -> updateProfile). Reusable save button shows loading state.
                                                --}}
                                                <form id="edit-profile-form" enctype="multipart/form-data" onsubmit="return false;"
                                                    data-is-convenor="{{ auth()->user()->hasRole('convenor') ? '1' : '0' }}"
                                                    data-is-assessor="{{ auth()->user()->hasRole('assessor') ? '1' : '0' }}">
                                                    <div data-profile-validation-alert class="hidden mb-4 p-4 rounded-lg border border-danger/50 bg-danger/5" role="alert">
                                                        <p class="font-semibold text-danger mb-2">Please fix the following errors:</p>
                                                        <ul data-profile-validation-list class="list-disc list-inside text-danger text-sm space-y-1"></ul>
                                                    </div>
                                                    <ul class="ti-list-group list-group-flush border rounded-3">
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Profile Picture </span>
                                                            <div class="mb-4 flex flex-col items-center">
                                                                <!-- Profile Picture Preview -->
                                                                <div class="mb-3" id="profile-picture-container">
                                                                    @if($existingProfilePicture)
                                                                        <img 
                                                                            src="{{ asset('storage/' . $existingProfilePicture) }}" 
                                                                            alt="Profile Picture" 
                                                                            class="w-24 h-24 rounded-full object-contain bg-primary/5 border-2 border-defaultborder dark:border-defaultborder/10 cursor-pointer hover:opacity-80 transition-opacity p-1"
                                                                            id="profile-picture-preview"
                                                                            onclick="openImagePreview('{{ asset('storage/' . $existingProfilePicture) }}')"
                                                                        >
                                                                    @else
                                                                        <div class="w-24 h-24 rounded-full bg-primary/10 flex items-center justify-center border-2 border-defaultborder dark:border-defaultborder/10" id="profile-picture-preview-placeholder">
                                                                            <i class="fe fe-user text-primary text-3xl"></i>
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                                
                                                                <!-- Upload Controls -->
                                                                <div class="flex flex-col gap-2 items-center w-full">
                                                                    <div class="flex flex-col items-center w-full max-w-xs">
                                                                        <label class="block w-full">
                                                                            <span class="sr-only">Choose Profile photo</span>
                                                                            <input 
                                                                                type="file" 
                                                                                accept="image/jpeg,image/jpg,image/png,image/webp"
                                                                                class="block w-full border border-gray-200 focus:shadow-sm dark:focus:shadow-white/10 rounded-sm text-sm focus:z-10 focus:outline-0 focus:border-gray-200 dark:focus:border-white/10 dark:border-white/10 text-textmuted dark:text-textmuted/50
                                                                                    file:me-4 file:py-2 file:px-4
                                                                                    file:rounded-s-sm file:border-0
                                                                                    file:text-sm file:font-semibold
                                                                                    file:bg-primary file:text-white
                                                                                    hover:file:bg-primary focus-visible:outline-none"
                                                                                id="profile-picture-input"
                                                                            >
                                                                        </label>
                                                                        <small class="text-muted text-xs text-center block mt-1">Accepted formats: JPG, JPEG, PNG, WEBP (Max: 2MB)</small>
                                                                    </div>
                                                                    @if($existingProfilePicture)
                                                                        <button 
                                                                            type="button"
                                                                            wire:click="removeProfilePicture"
                                                                            class="ti-btn ti-btn-sm ti-btn-danger btn-wave"
                                                                            onclick="return confirm('Are you sure you want to remove your profile picture?')"
                                                                        >
                                                                            <i class="ti ti-trash me-1"></i>Remove Picture
                                                                        </button>
                                                                    @endif
                                                                    @error('profilePicture')
                                                                        <div class="text-danger small mt-1 text-center">{{ $message }}</div>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                        </li>
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Personal Info </span>
                                                            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 items-center">
                                                                <div class="xl:col-span-3 col-span-12">
                                                                    <div class="leading-none">
                                                                        <span class="font-medium">Institute UserName <span class="text-danger">*</span> :</span>
                                                                    </div>
                                                                </div>
                                                                <div class="xl:col-span-9 col-span-12">
                                                                    <input 
                                                                        type="text" 
                                                                        id="profile-name"
                                                                        name="name"
                                                                        class="form-control @error('name') border-danger ring-2 ring-red-500 @enderror" 
                                                                        placeholder="Enter your name" 
                                                                        wire:model.defer="name"
                                                                        required
                                                                        data-profile-field
                                                                    >
                                                                    @error('name')
                                                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                                                    @enderror
                                                                    <div data-profile-error="name" class="text-danger small mt-1" style="display:none"></div>
                                                                </div>
                                                                <div class="xl:col-span-3 col-span-12">
                                                                    <div class="leading-none">
                                                                        <span class="font-medium">Institute User Email <span class="text-danger">*</span> :</span>
                                                                    </div>
                                                                </div>
                                                                <div class="xl:col-span-9 col-span-12">
                                                                    <input 
                                                                        type="email" 
                                                                        id="profile-email"
                                                                        name="email"
                                                                        class="form-control @error('email') border-danger ring-2 ring-red-500 @enderror" 
                                                                        placeholder="Enter your email" 
                                                                        wire:model.defer="email"
                                                                        required
                                                                        data-profile-field
                                                                    >
                                                                    @error('email')
                                                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                                                    @enderror
                                                                    <div data-profile-error="email" class="text-danger small mt-1" style="display:none"></div>
                                                                </div>
                                                            </div>
                                                        </li>

                                                    @php
                                                        $user = auth()->user();
                                                        $isConvenor = $user->hasRole('convenor');
                                                        $isAssessor = $user->hasRole('assessor');
                                                    @endphp

                                                    @if($isConvenor)
                                                    {{-- Convenor Profile Section --}}
                                                    <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Convenor Information</span>
                                                            
                                                            {{-- Basic Information --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Basic Information</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-contact-number
                                                                            wireModel="phone"
                                                                            name="phone"
                                                                            label="Mobile Number"
                                                                            type="mobile"
                                                                            :required="true"
                                                                            errorKey="phone"
                                                                            colSpan=""
                                                                        />
                                                                        <div data-profile-error="phone" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- Employment Details --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Employment Details</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="job_type_id" class="ti-form-label">Employment Type <span class="text-danger">*</span></label>
                                                                        <x-reusable-dropdown
                                                                            :options="$jobOptions"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="job_type_id"
                                                                            placeholder="Select Employment Type"
                                                                            searchPlaceholder="Search employment type..."
                                                                            :required="true"
                                                                            errorKey="job_type_id"
                                                                        />
                                                                        @error('job_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="job_type_id" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="designation_id" class="ti-form-label">Designation <span class="text-danger">*</span></label>
                                                                        <x-reusable-dropdown
                                                                            :options="$designationOptions"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="designation_id"
                                                                            placeholder="Select Designation"
                                                                            searchPlaceholder="Search designation..."
                                                                            :required="true"
                                                                            errorKey="designation_id"
                                                                        />
                                                                        @error('designation_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="designation_id" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="wing_id" class="ti-form-label">Wing/Section <span class="text-danger">*</span></label>
                                                                        <x-reusable-dropdown
                                                                            :options="$wingOptions"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="wing_id"
                                                                            placeholder="Select Wing/Section"
                                                                            searchPlaceholder="Search wing..."
                                                                            :required="true"
                                                                            errorKey="wing_id"
                                                                        />
                                                                        @error('wing_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="wing_id" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- E-Signature --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">E-Signature</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-12 col-span-12">
                                                                        <x-reusable-file-picker
                                                                            wireModel="e_signature"
                                                                            name="e_signature"
                                                                            label="Upload Signature"
                                                                            :required="false"
                                                                            errorKey="e_signature"
                                                                            accept="image/*,.pdf"
                                                                            :maxSizeBytes="2097152"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                            helpText="Upload your signature (Image or PDF, max 2MB). File will be uploaded on Save."
                                                                        />
                                                                        @if($existing_signature)
                                                                            <div class="mt-2">
                                                                                <p class="text-sm text-muted mb-2">Current Signature:</p>
                                                                                @if(str_contains($existing_signature, '.pdf'))
                                                                                    <a href="{{ Storage::url($existing_signature) }}" target="_blank" class="text-primary">View PDF</a>
                                                                                @else
                                                                                    <img src="{{ Storage::url($existing_signature) }}" alt="Signature" class="max-w-xs border rounded">
                                                                                @endif
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>

                                                    </li>
                                                    @endif

                                                    @if($isAssessor)
                                                    {{-- Assessor Profile Section --}}
                                                    <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Assessor Information</span>
                                                            
                                                            {{-- Personal Information (3 rows x 2 columns) --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Personal Information</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    {{-- Row 1 --}}
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-text-field
                                                                            wireModel="assessor_name"
                                                                            name="assessor_name"
                                                                            label="Assessor Name"
                                                                            :required="true"
                                                                            errorKey="assessor_name"
                                                                            placeholder="Enter assessor name"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                        <div data-profile-error="assessor_name" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-cnic-field
                                                                            wireModel="assessor_cnic"
                                                                            name="assessor_cnic"
                                                                            label="CNIC"
                                                                            :required="true"
                                                                            errorKey="assessor_cnic"
                                                                            storeFormat="formatted"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                        <div data-profile-error="assessor_cnic" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    {{-- Row 2 --}}
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-contact-number
                                                                            wireModel="assessor_mobile"
                                                                            name="assessor_mobile"
                                                                            label="Mobile"
                                                                            type="mobile"
                                                                            :required="true"
                                                                            errorKey="assessor_mobile"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                        <div data-profile-error="assessor_mobile" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-text-field
                                                                            wireModel="assessorFatherName"
                                                                            name="assessorFatherName"
                                                                            label="Father's/Husband's Name"
                                                                            :required="false"
                                                                            errorKey="assessorFatherName"
                                                                            placeholder="Enter father's/husband's name"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                    </div>
                                                                    {{-- Row 3 --}}
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-date-picker
                                                                            wireModel="assessor_dob"
                                                                            name="assessor_dob"
                                                                            label="Date of Birth"
                                                                            :required="true"
                                                                            errorKey="assessor_dob"
                                                                            maxDate="today"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                        <div data-profile-error="assessor_dob" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-dropdown
                                                                            :options="$this->getGenderOptions()"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="gender"
                                                                            label="Gender"
                                                                            :required="true"
                                                                            errorKey="gender"
                                                                            placeholder="-- Select Gender --"
                                                                            searchPlaceholder="Search gender..."
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                        />
                                                                        <div data-profile-error="gender" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- Address Information --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Address Information</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-12 col-span-12">
                                                                        <label for="permanent_address" class="ti-form-label">Permanent Address <span class="text-danger">*</span></label>
                                                                        <textarea id="permanent_address" name="permanent_address" wire:model.defer="permanent_address" class="form-control @error('permanent_address') is-invalid border-danger @enderror" placeholder="Enter permanent address" rows="3" required data-profile-field></textarea>
                                                                        @error('permanent_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="permanent_address" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-12 col-span-12">
                                                                        <label for="present_address" class="ti-form-label">Present Address <span class="text-danger">*</span></label>
                                                                        <textarea id="present_address" name="present_address" wire:model.defer="present_address" class="form-control @error('present_address') is-invalid border-danger @enderror" placeholder="Enter present address" rows="3" required data-profile-field></textarea>
                                                                        @error('present_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="present_address" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- Professional Information --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Professional Information</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <label for="assessorDesignation" class="ti-form-label">Designation</label>
                                                                        <input type="text" id="assessorDesignation" wire:model.defer="assessorDesignation" class="form-control @error('assessorDesignation') is-invalid border-danger @enderror" placeholder="Enter designation">
                                                                        @error('assessorDesignation')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <label for="experience_duration" class="ti-form-label">Experience Duration (years)</label>
                                                                        <input type="number" id="experience_duration" name="experience_duration" wire:model.defer="experience_duration" min="0" max="100" class="form-control @error('experience_duration') is-invalid border-danger @enderror" placeholder="Enter years of experience">
                                                                        @error('experience_duration')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <label for="trade_expert1" class="ti-form-label">Trade Sector Expertise 1</label>
                                                                        <x-reusable-dropdown
                                                                            :options="$tradeOptions"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="trade_expert1"
                                                                            placeholder="-- Select Trade Sector --"
                                                                            searchPlaceholder="Search trade..."
                                                                            :required="false"
                                                                            errorKey="trade_expert1"
                                                                        />
                                                                        @error('trade_expert1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <label for="trade_expert2" class="ti-form-label">Trade Sector Expertise 2</label>
                                                                        <x-reusable-dropdown
                                                                            :options="$tradeOptions"
                                                                            valueField="id"
                                                                            displayField="name"
                                                                            wireModel="trade_expert2"
                                                                            placeholder="-- Select Trade Sector --"
                                                                            searchPlaceholder="Search trade..."
                                                                            :required="false"
                                                                            errorKey="trade_expert2"
                                                                        />
                                                                        @error('trade_expert2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-12 col-span-12">
                                                                        <label for="experience" class="ti-form-label">Field of Expertise</label>
                                                                        <textarea id="experience" wire:model.defer="experience" class="form-control @error('experience') is-invalid border-danger @enderror" placeholder="Enter field of expertise" rows="3"></textarea>
                                                                        @error('experience')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- Qualification Details --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Qualification Details</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="assessor_qualification" class="ti-form-label">Highest Qualification <span class="text-danger">*</span></label>
                                                                        <input type="text" id="assessor_qualification" name="assessor_qualification" wire:model.defer="assessor_qualification" class="form-control @error('assessor_qualification') is-invalid border-danger @enderror" placeholder="Enter highest qualification" required data-profile-field>
                                                                        @error('assessor_qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                        <div data-profile-error="assessor_qualification" class="text-danger text-sm mt-1" style="display:none"></div>
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="professional_qualification" class="ti-form-label">Professional Qualification</label>
                                                                        <input type="text" id="professional_qualification" wire:model.defer="professional_qualification" class="form-control @error('professional_qualification') is-invalid border-danger @enderror" placeholder="Enter professional qualification">
                                                                        @error('professional_qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="relevant_qualification" class="ti-form-label">Relevant Qualification</label>
                                                                        <input type="text" id="relevant_qualification" wire:model.defer="relevant_qualification" class="form-control @error('relevant_qualification') is-invalid border-danger @enderror" placeholder="Enter relevant qualification">
                                                                        @error('relevant_qualification')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-file-picker
                                                                            wireModel="degree_picture"
                                                                            name="degree_picture"
                                                                            label="Latest Degree Picture"
                                                                            :required="false"
                                                                            errorKey="degree_picture"
                                                                            accept="image/*,.pdf"
                                                                            :maxSizeBytes="2097152"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                            helpText="Upload your latest degree (Image or PDF, max 2MB). File will be uploaded on Save."
                                                                        />
                                                                        @if($existing_degree_picture)
                                                                            <div class="mt-2">
                                                                                <p class="text-sm text-muted mb-2">Current Degree Picture:</p>
                                                                                @if(str_contains($existing_degree_picture, '.pdf'))
                                                                                    <a href="{{ Storage::url($existing_degree_picture) }}" target="_blank" class="text-primary">View PDF</a>
                                                                                @else
                                                                                    <img src="{{ Storage::url($existing_degree_picture) }}" alt="Degree" class="max-w-xs border rounded">
                                                                                @endif
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                    <div class="xl:col-span-6 col-span-12">
                                                                        <x-reusable-file-picker
                                                                            wireModel="certification_picture"
                                                                            name="certification_picture"
                                                                            label="Professional Certification Picture"
                                                                            :required="false"
                                                                            errorKey="certification_picture"
                                                                            accept="image/*,.pdf"
                                                                            :maxSizeBytes="2097152"
                                                                            colSpan="xl:col-span-12 col-span-12"
                                                                            helpText="Upload your professional certification (Image or PDF, max 2MB). File will be uploaded on Save."
                                                                        />
                                                                        @if($existing_certification_picture)
                                                                            <div class="mt-2">
                                                                                <p class="text-sm text-muted mb-2">Current Certification Picture:</p>
                                                                                @if(str_contains($existing_certification_picture, '.pdf'))
                                                                                    <a href="{{ Storage::url($existing_certification_picture) }}" target="_blank" class="text-primary">View PDF</a>
                                                                                @else
                                                                                    <img src="{{ Storage::url($existing_certification_picture) }}" alt="Certification" class="max-w-xs border rounded">
                                                                                @endif
                                                                            </div>
                                                                        @endif
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {{-- Bank Details --}}
                                                            <div class="mb-4">
                                                                <h6 class="text-sm font-semibold mb-3">Bank Details</h6>
                                                                <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="assessor_bank_name" class="ti-form-label">Bank Name</label>
                                                                        <input type="text" id="assessor_bank_name" wire:model.defer="assessor_bank_name" class="form-control @error('assessor_bank_name') is-invalid border-danger @enderror" placeholder="Enter bank name">
                                                                        @error('assessor_bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="assessor_account_no" class="ti-form-label">Account Number</label>
                                                                        <input type="text" id="assessor_account_no" wire:model.defer="assessor_account_no" class="form-control @error('assessor_account_no') is-invalid border-danger @enderror" placeholder="Enter account number">
                                                                        @error('assessor_account_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                    <div class="xl:col-span-4 col-span-12">
                                                                        <label for="assessor_account_title" class="ti-form-label">Account Title</label>
                                                                        <input type="text" id="assessor_account_title" wire:model.defer="assessor_account_title" class="form-control @error('assessor_account_title') is-invalid border-danger @enderror" placeholder="Enter account title">
                                                                        @error('assessor_account_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                                    </div>
                                                                </div>
                                                            </div>

                                                    </li>
                                                    @endif

                                                    {{-- Single Save Button (reusable component with loader) --}}
                                                    <li class="ti-list-group-item p-4">
                                                        <div class="flex justify-start gap-2">
                                                            <x-reusable-save-button
                                                                loading="isSaving"
                                                                text="Save Profile"
                                                                loadingText="Saving..."
                                                                icon="ti ti-device-floppy"
                                                                type="button"
                                                                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center"
                                                                onClick="handleSave()"
                                                            />
                                                        </div>
                                                    </li>
                                                </ul>
                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            </div>
                                            @if($institute)
                                                <!-- Edit Institute Basic Info Tab -->
                                                <div class="tab-pane p-0 border-0 hidden" id="edit-institute-basic-info-tab-pane" role="tabpanel" tabindex="0">
                                                    <div x-data="instituteBasicInfoForm()">
                                                        <form
                                                            method="POST"
                                                            id="institute-basic-info-form"
                                                            novalidate
                                                        >
                                                            @csrf
                                                            <ul class="ti-list-group list-group-flush border rounded-3">
                                                                <li class="ti-list-group-item p-4">
                                                                    <span class="font-medium text-[15px] block mb-3">Principal Details</span>
                                                                    
                                                                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                                                                        {{-- Institute Name --}}
                                                                        <x-reusable-text-field
                                                                            wireModel=""
                                                                            label="Institute Name"
                                                                            errorKey="institute_name"
                                                                            placeholder="Enter institute name"
                                                                            colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 col-span-12"
                                                                            x-model="data.institute_name"
                                                                            disabled="true"
                                                                        />

                                                                        {{-- Principal Name --}}
                                                                        <x-reusable-text-field
                                                                            wireModel=""
                                                                            name="principal_name"
                                                                            label="Principal Name"
                                                                            :required="false"
                                                                            errorKey="principal_name"
                                                                            placeholder="Enter principal name"
                                                                            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12"
                                                                            x-model="data.principal_name"
                                                                        />

                                                                        {{-- Principal Email --}}
                                                                        <x-reusable-text-field
                                                                            wireModel=""
                                                                            name="principal_email"
                                                                            label="Principal Email"
                                                                            :required="false"
                                                                            errorKey="principal_email"
                                                                            placeholder="Enter principal email"
                                                                            colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12"
                                                                            x-model="data.principal_email"
                                                                        />

                                                                        {{-- Principal CNIC (format & validation like stepper) --}}
                                                                        <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 col-span-12">
                                                                            <label class="ti-form-label">Principal CNIC</label>
                                                                            <input
                                                                                type="text"
                                                                                name="principal_cnic"
                                                                                class="form-control"
                                                                                style="padding: 0.6rem 0.75rem !important;"
                                                                                placeholder="xxxxx-xxxxxxx-x"
                                                                                maxlength="15"
                                                                                x-model="data.principal_cnic"
                                                                                @input="formatPrincipalCnicInput($event)"
                                                                                @blur="formatPrincipalCnicInput($event)"
                                                                            >
                                                                            <small class="text-muted">Format: xxxxx-xxxxxxx-x (13 digits)</small>
                                                                        </div>

                                                                        {{-- Principal Mobile --}}
                                                                        <x-reusable-contact-number
                                                                            wireModel=""
                                                                            name="principal_mobile"
                                                                            label="Principal Mobile"
                                                                            type="mobile"
                                                                            :required="false"
                                                                            errorKey="principal_mobile"
                                                                            x-model="data.principal_mobile"
                                                                        />
                                                                        
                                                                    </div>

                                                                    <div class="flex justify-start gap-2 mt-4">
                                                                        <button 
                                                                            type="button" 
                                                                            class="ti-btn ti-btn-sm ti-btn-primary btn-wave"
                                                                            @click.prevent="saveInstituteInfo()"
                                                                            :disabled="isSaving || !isFormValid"
                                                                        >
                                                                            <template x-if="!isSaving">
                                                                                <span><i class="ti ti-device-floppy me-2"></i>Update Institute Info</span>
                                                                            </template>
                                                                            <template x-if="isSaving">
                                                                                <span><i class="ti ti-loader-2 me-2 animate-spin"></i>Saving...</span>
                                                                            </template>
                                                                        </button>
                                                                    </div>
                                                                </li>
                                                            </ul>
                                                        </form>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End:: row-1 -->
        
        <!-- Image Preview Modal -->
        <div id="imagePreviewModal" class="fixed inset-0 z-[9999] hidden items-center justify-center bg-black/70 backdrop-blur-sm" onclick="closeImagePreview()">
            <div class="relative w-full h-full flex items-center justify-center p-4" onclick="event.stopPropagation()">
                <button 
                    onclick="closeImagePreview()" 
                    class="absolute top-4 right-4 z-10 bg-white dark:bg-bodybg rounded-full p-2 shadow-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                    aria-label="Close"
                >
                    <i class="ti ti-x text-xl text-defaulttextcolor dark:text-white"></i>
                </button>
                <img 
                    id="previewModalImage" 
                    src="" 
                    alt="Profile Picture Preview" 
                    class="w-[250px] h-[250px] rounded-lg shadow-2xl"
                    style="object-fit: contain; object-position: center;"
                >
            </div>
        </div>
    </div>
</div>
</div>

@push('scripts')
<script>
    // Avatar icon: click opens file dialog; on select validate and save profile picture (no modal)
    (function() {
        const MAX_SIZE_BYTES = 2 * 1024 * 1024; // 2MB
        const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        function validateProfilePictureFile(file) {
            if (!file) return 'Please select an image file.';
            if (!ALLOWED_TYPES.includes(file.type)) return 'Invalid format. Use JPG, JPEG, PNG or WEBP.';
            if (file.size > MAX_SIZE_BYTES) return 'Image must be 2MB or smaller.';
            return null;
        }
        function bindAvatarProfilePictureInput() {
            const input = document.getElementById('avatar-profile-picture-input');
            const btn = input && input.nextElementSibling;
            if (!input) return;
            input.addEventListener('change', function() {
                const file = this.files && this.files[0];
                const err = validateProfilePictureFile(file);
                if (err) {
                    if (typeof alert !== 'undefined') alert(err);
                    this.value = '';
                    return;
                }
                let wireEl = input.closest('[wire\\:id]');
                if (!wireEl) wireEl = document.querySelector('[wire\\:id]');
                const comp = wireEl && typeof Livewire !== 'undefined' && window.Livewire.find(wireEl.getAttribute('wire:id'));
                if (!comp) {
                    if (typeof alert !== 'undefined') alert('Unable to save. Please refresh and try again.');
                    this.value = '';
                    return;
                }
                if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
                window.dispatchEvent(new CustomEvent('loading-modal:open', { detail: { message: 'Updating profile...' } }));
                function closeModal() {
                    window.dispatchEvent(new CustomEvent('loading-modal:close'));
                    if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
                    input.value = '';
                }
                comp.upload('profilePicture', file, function() {
                    comp.call('updateProfile').then(function() {
                        closeModal();
                    }).catch(function(e) {
                        closeModal();
                        if (typeof alert !== 'undefined') alert('Failed to save profile picture. Please try again.');
                    });
                }, function(err) {
                    closeModal();
                    if (typeof alert !== 'undefined') alert('Upload failed. Please try again.');
                });
            });
        }
        document.addEventListener('DOMContentLoaded', bindAvatarProfilePictureInput);
        document.addEventListener('livewire:navigated', function() { setTimeout(bindAvatarProfilePictureInput, 100); });
    })();

    // Tabs are managed by Preline (HS Tabs). Avoid custom tab JS here,
    // as it can conflict with Preline autoInit and cause runtime errors.

    // Keep active tab stable across Livewire morphs / perceived reloads.
    const __PROFILE_TAB_STORAGE_KEY = 'profile_active_hs_tab';

    function getStoredProfileTab() {
        try { return localStorage.getItem(__PROFILE_TAB_STORAGE_KEY); } catch (_) { return null; }
    }

    function storeProfileTab(target) {
        try { localStorage.setItem(__PROFILE_TAB_STORAGE_KEY, String(target || '')); } catch (_) {}
    }

    function normalizeProfileTabs(activeTarget) {
        if (activeTarget === '#edit-profile-tab-pane') activeTarget = '#profile-about-tab-pane';
        const nav = document.getElementById('myTab');
        const content = document.getElementById('profile-tabs');
        if (!nav || !content) return;

        const buttons = nav.querySelectorAll('[data-hs-tab]');
        const panes = content.querySelectorAll('.tab-pane[id]');

        // Normalize buttons: exactly one is active.
        buttons.forEach((btn) => {
            const t = btn.getAttribute('data-hs-tab');
            const isActive = !!activeTarget && t === activeTarget;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
        });

        // Normalize panes: exactly one visible; remove conflicting bootstrap-ish classes.
        panes.forEach((pane) => {
            const selector = '#' + pane.id;
            const isActive = !!activeTarget && selector === activeTarget;
            if (isActive) {
                pane.classList.remove('hidden');
                pane.classList.add('show', 'active');
            } else {
                pane.classList.add('hidden');
                pane.classList.remove('show', 'active');
            }
        });
    }

    // Debounce Preline init to avoid bursts during Livewire morphs.
    let __prelineInitQueued = false;
    function queuePrelineInit(reason) {
        if (__prelineInitQueued) return;
        __prelineInitQueued = true;
        const desired = getStoredProfileTab();
        requestAnimationFrame(() => {
            __prelineInitQueued = false;
            safePrelineInit();
            if (desired) normalizeProfileTabs(desired);
        });
    }

    // Re-initialize Preline (tabs, etc.) after Livewire DOM updates so tab state stays in sync
    function safePrelineInit() {
        try {
            if (typeof HSStaticMethods !== 'undefined' && typeof HSStaticMethods.autoInit === 'function') {
                HSStaticMethods.autoInit();
            } else if (typeof window.HS !== 'undefined' && typeof window.HS.autoInit === 'function') {
                window.HS.autoInit();
            }
        } catch (e) {
            console.debug('Preline re-init skipped:', e);
        }
    }

    // Function to open image preview modal
    function openImagePreview(imageSrc) {
        const modal = document.getElementById('imagePreviewModal');
        const modalImage = document.getElementById('previewModalImage');
        
        if (modal && modalImage) {
            modalImage.src = imageSrc;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }
    
    // Function to close image preview modal
    function closeImagePreview() {
        const modal = document.getElementById('imagePreviewModal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    // Edit Profile modal (opened from avatar icon)
    function openEditProfileModal() {
        const modal = document.getElementById('edit-profile-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex', 'items-center', 'justify-center');
            document.body.style.overflow = 'hidden';
            setTimeout(function() { reinitDatePickers(); }, 200);
        }
    }
    function closeEditProfileModal() {
        const modal = document.getElementById('edit-profile-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex', 'items-center', 'justify-center');
            document.body.style.overflow = '';
        }
    }
    
    // Close modals on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeImagePreview();
            closeEditProfileModal();
        }
    });

    // Client-side profile form validation (no server hit). Runtime errors on blur; block Save when invalid.
    window.profileFormValidation = {
        validators: {
            name: (v) => {
                v = (v || '').trim();
                if (!v) return 'Name is required.';
                if (v.length > 255) return 'Name must not exceed 255 characters.';
                return null;
            },
            email: (v) => {
                v = (v || '').trim();
                if (!v) return 'Email is required.';
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Please enter a valid email address.';
                if (v.length > 255) return 'Email must not exceed 255 characters.';
                return null;
            },
            phone: (v) => {
                const d = (v || '').replace(/\D/g, '');
                if (!d) return 'Mobile number is required.';
                if (d.length === 12 && d.startsWith('92')) return null;
                if (d.length === 11 && d.startsWith('03')) return null;
                if (d.length === 10 && d.startsWith('3')) return null;
                return 'Enter a valid Pakistan mobile (11 digits e.g. 03001234567 or 0300-1234567).';
            },
            job_type_id: (v) => (!v && v !== 0) ? 'Employment type is required.' : null,
            designation_id: (v) => (!v && v !== 0) ? 'Designation is required.' : null,
            wing_id: (v) => (!v && v !== 0) ? 'Wing/Section is required.' : null,
            assessor_name: (v) => {
                v = (v || '').trim();
                if (!v) return 'Assessor name is required.';
                if (v.length > 255) return 'Assessor name must not exceed 255 characters.';
                return null;
            },
            assessor_cnic: (v) => {
                v = (v || '').trim();
                if (!v) return 'CNIC is required.';
                if (!/^\d{5}-\d{7}-\d{1}$/.test(v)) return 'CNIC must be in format xxxxx-xxxxxxx-x.';
                return null;
            },
            assessor_mobile: (v) => {
                const d = (v || '').replace(/\D/g, '');
                if (!d) return 'Mobile number is required.';
                if (d.length === 12 && d.startsWith('92')) return null;
                if (d.length === 11 && d.startsWith('03')) return null;
                if (d.length === 10 && d.startsWith('3')) return null;
                return 'Enter a valid Pakistan mobile (11 digits e.g. 03001234567 or 0300-1234567).';
            },
            assessor_dob: (v) => {
                v = (v || '').trim();
                if (!v) return 'Date of birth is required.';
                if (!/^\d{2}-\d{2}-\d{4}$/.test(v)) return 'Use format dd-mm-yyyy.';
                return null;
            },
            gender: (v) => (!v && v !== 0) ? 'Gender is required.' : null,
            permanent_address: (v) => {
                v = (v || '').trim();
                if (!v) return 'Permanent address is required.';
                if (v.length > 500) return 'Permanent address must not exceed 500 characters.';
                return null;
            },
            present_address: (v) => {
                v = (v || '').trim();
                if (!v) return 'Present address is required.';
                if (v.length > 500) return 'Present address must not exceed 500 characters.';
                return null;
            },
            assessor_qualification: (v) => {
                v = (v || '').trim();
                if (!v) return 'Highest qualification is required.';
                if (v.length > 255) return 'Highest qualification must not exceed 255 characters.';
                return null;
            }
        },
        getInput(form, name) {
            const sel = form.querySelector('input[name="' + name + '"], textarea[name="' + name + '"]');
            return sel ? sel.value : '';
        },
        clearError(form, field) {
            const el = form.querySelector('[data-profile-error="' + field + '"]');
            const inp = form.querySelector('input[name="' + field + '"], textarea[name="' + field + '"]');
            if (el) { el.style.display = 'none'; el.textContent = ''; }
            if (inp) { inp.classList.remove('border-danger', 'ring-2', 'ring-red-500', 'is-invalid'); }
        },
        showError(form, field, msg) {
            const el = form.querySelector('[data-profile-error="' + field + '"]');
            const inp = form.querySelector('input[name="' + field + '"], textarea[name="' + field + '"]');
            if (el) { el.textContent = msg; el.style.display = 'block'; }
            if (inp) { inp.classList.add('border-danger', 'ring-2', 'ring-red-500', 'is-invalid'); }
        },
        clearAllErrors(form) {
            const alertEl = form.querySelector('[data-profile-validation-alert]');
            const listEl = form.querySelector('[data-profile-validation-list]');
            if (alertEl) alertEl.classList.add('hidden');
            if (listEl) listEl.innerHTML = '';
            form.querySelectorAll('[data-profile-error]').forEach(el => {
                const f = el.getAttribute('data-profile-error');
                if (f) this.clearError(form, f);
            });
        },
        validateField(form, field) {
            const fn = this.validators[field];
            if (!fn) return true;
            const val = this.getInput(form, field);
            const err = fn(val);
            this.clearError(form, field);
            if (err) { this.showError(form, field, err); return false; }
            return true;
        },
        validateAll(form) {
            if (!form || form.id !== 'edit-profile-form') return true;
            this.clearAllErrors(form);
            const isConv = form.dataset.isConvenor === '1';
            const isAssess = form.dataset.isAssessor === '1';
            const errors = [];
            const fields = ['name', 'email'];
            if (isConv) fields.push('phone', 'job_type_id', 'designation_id', 'wing_id');
            if (isAssess) fields.push('assessor_name', 'assessor_cnic', 'assessor_mobile', 'assessor_dob', 'gender', 'permanent_address', 'present_address', 'assessor_qualification');
            fields.forEach(f => {
                const fn = this.validators[f];
                if (!fn) return;
                const val = this.getInput(form, f);
                const err = fn(val);
                this.clearError(form, f);
                if (err) {
                    this.showError(form, f, err);
                    errors.push(err);
                }
            });
            if (errors.length) {
                const alertEl = form.querySelector('[data-profile-validation-alert]');
                const listEl = form.querySelector('[data-profile-validation-list]');
                if (alertEl && listEl) {
                    listEl.innerHTML = errors.map(e => '<li>' + e + '</li>').join('');
                    alertEl.classList.remove('hidden');
                    alertEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                return false;
            }
            return true;
        }
    };

    function setupProfileBlurValidation() {
        const form = document.getElementById('edit-profile-form');
        if (!form || form.dataset.profileBlurBound === '1') return;
        form.dataset.profileBlurBound = '1';
        const fields = ['name', 'email', 'phone', 'job_type_id', 'designation_id', 'wing_id', 'assessor_name', 'assessor_cnic', 'assessor_mobile', 'assessor_dob', 'gender', 'permanent_address', 'present_address', 'assessor_qualification'];
        form.addEventListener('focusout', function(e) {
            const t = e.target;
            if (!t || !form.contains(t)) return;
            let f = (t.getAttribute && t.getAttribute('name')) || (t.id === 'profile-name' ? 'name' : null) || (t.id === 'profile-email' ? 'email' : null);
            if (f && fields.indexOf(f) !== -1 && window.profileFormValidation.validators[f]) {
                window.profileFormValidation.validateField(form, f);
            }
        }, true);
    }

    // Alpine component for Edit Profile tab: save button loading state + handleSave (used by x-reusable-save-button)
    window.profileFormSaveState = function() {
        return {
            isSaving: false,
            async handleSave() {
                const form = document.getElementById('edit-profile-form');
                if (!form || !window.profileFormValidation.validateAll(form)) return;

                const wireEl = form.closest('[wire\\:id]');
                const comp = wireEl && typeof Livewire !== 'undefined' ? Livewire.find(wireEl.getAttribute('wire:id')) : null;
                if (!comp) return;

                this.isSaving = true;
                try {
                    const uploads = [];
                    const profileInput = document.getElementById('profile-picture-input');
                    if (profileInput && profileInput.files && profileInput.files[0]) {
                        uploads.push({ model: 'profilePicture', file: profileInput.files[0] });
                    }
                    document.querySelectorAll('input.js-lw-file-picker[data-lw-model]').forEach((input) => {
                        const model = input.getAttribute('data-lw-model');
                        if (model && input.files && input.files[0]) {
                            uploads.push({ model, file: input.files[0] });
                        }
                    });

                    if (uploads.length === 0) {
                        await comp.call('updateProfile');
                        return;
                    }

                    for (let i = 0; i < uploads.length; i++) {
                        const item = uploads[i];
                        await new Promise((resolve, reject) => {
                            comp.upload(item.model, item.file, () => resolve(), (err) => reject(err));
                        });
                        if (i < uploads.length - 1) await new Promise(r => setTimeout(r, 150));
                    }
                    await comp.call('updateProfile');
                    if (typeof closeEditProfileModal === 'function') closeEditProfileModal();
                } catch (err) {
                    console.error('Profile save error:', err);
                    if (typeof alert !== 'undefined') alert('Failed to save. Please try again.');
                } finally {
                    this.isSaving = false;
                }
            }
        };
    };

    function initProfileFormValidation() {
        setupProfileBlurValidation();
    }
    initProfileFormValidation();
    document.addEventListener('livewire:navigated', function() { setTimeout(initProfileFormValidation, 50); });
    document.addEventListener('DOMContentLoaded', function() { setTimeout(initProfileFormValidation, 100); });
    
    document.addEventListener('DOMContentLoaded', function() {
        const profilePictureInput = document.getElementById('profile-picture-input');
        const profilePictureContainer = document.getElementById('profile-picture-container');
        const livewireInput = document.getElementById('profile-picture-livewire-input');
        
        function updatePreview(file) {
            if (!file || !profilePictureContainer) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                const placeholder = document.getElementById('profile-picture-preview-placeholder');
                if (placeholder) {
                    placeholder.remove();
                }
                
                let profilePicturePreview = document.getElementById('profile-picture-preview');
                if (!profilePicturePreview) {
                    profilePicturePreview = document.createElement('img');
                    profilePicturePreview.id = 'profile-picture-preview';
                    profilePicturePreview.className = 'w-24 h-24 rounded-full object-contain bg-primary/5 border-2 border-defaultborder dark:border-defaultborder/10 cursor-pointer hover:opacity-80 transition-opacity p-1';
                    profilePicturePreview.alt = 'Profile Picture Preview';
                    profilePictureContainer.appendChild(profilePicturePreview);
                }
                
                profilePicturePreview.src = e.target.result;
                profilePicturePreview.style.display = 'block';
                profilePicturePreview.onclick = function() {
                    openImagePreview(this.src);
                };
            };
            reader.onerror = function() {
                console.error('Error reading file');
            };
            reader.readAsDataURL(file);
        }
        
        if (profilePictureInput) {
            profilePictureInput.addEventListener('change', function(e) {
                const file = e.target.files[0];
                if (file) {
                    const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
                    if (!validTypes.includes(file.type)) {
                        alert('Please select a valid image file (JPG, PNG, or WEBP)');
                        e.target.value = '';
                        return;
                    }
                    
                    if (file.size > 2 * 1024 * 1024) {
                        alert('File size must be less than 2MB');
                        e.target.value = '';
                        return;
                    }
                    
                    updatePreview(file);
                }
            });
        }

        const existingPreview = document.getElementById('profile-picture-preview');
        if (existingPreview && !existingPreview.onclick) {
            existingPreview.onclick = function() {
                openImagePreview(this.src);
            };
        }
    });
    
    // Handle Livewire file upload updates and re-init Preline tabs after morph
    document.addEventListener('livewire:init', () => {
        // Avoid double-hooking when Livewire re-evaluates scripts.
        if (window.__profileTabsLivewireHooked) return;
        window.__profileTabsLivewireHooked = true;

        Livewire.hook('morph.updated', ({ el, component }) => {
            const input = document.getElementById('profile-picture-input');
            if (input && input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('profile-picture-preview');
                    if (preview) {
                        preview.src = e.target.result;
                        if (!preview.onclick) {
                            preview.onclick = function() {
                                openImagePreview(this.src);
                            };
                        }
                    }
                };
                reader.readAsDataURL(input.files[0]);
            }
            
            const preview = document.getElementById('profile-picture-preview');
            if (preview && preview.src) {
                preview.onclick = function() {
                    openImagePreview(this.src);
                };
            }

            // Re-init Preline (debounced) and normalize back to stored active tab
            queuePrelineInit('livewire-morph.updated');
        });
        
        // Listen for profile-updated event to refresh header/sidebar images WITHOUT reloading the page
        Livewire.on('profile-updated', (payload = {}) => {
            const url = payload?.profilePictureUrl || null;
            const name = (payload && typeof payload.name === 'string') ? payload.name : null;
            const email = (payload && typeof payload.email === 'string') ? payload.email : null;
            const defaultSidebarUrl = @js(asset('build/assets/images/faces/11.jpg'));

            // Update sidebar image if present
            const sidebarImg = document.getElementById('sidebar-profile-picture');
            if (sidebarImg) sidebarImg.src = url || defaultSidebarUrl;

            // Update in-page preview if present
            const preview = document.getElementById('profile-picture-preview');
            if (preview) {
                if (url) {
                    preview.src = url;
                    preview.style.display = '';
                } else {
                    preview.style.display = 'none';
                }
            }

            // Header + dropdown avatars (rendered with stable IDs in header.blade.php)
            const headerImg = document.getElementById('header-profile-picture');
            const headerIcon = document.getElementById('header-profile-icon');
            const dropdownImg = document.getElementById('dropdown-profile-picture');
            const dropdownIcon = document.getElementById('dropdown-profile-icon');

            if (url) {
                if (headerImg) { headerImg.src = url; headerImg.style.display = ''; }
                if (dropdownImg) { dropdownImg.src = url; dropdownImg.style.display = ''; }
                if (headerIcon) headerIcon.style.display = 'none';
                if (dropdownIcon) dropdownIcon.style.display = 'none';
            } else {
                if (headerImg) headerImg.style.display = 'none';
                if (dropdownImg) dropdownImg.style.display = 'none';
                if (headerIcon) headerIcon.style.display = '';
                if (dropdownIcon) dropdownIcon.style.display = '';
            }

            // Names/emails (optional live update)
            if (name) {
                const sidebarName = document.getElementById('sidebar-profile-name');
                if (sidebarName) sidebarName.textContent = name;
                const headerName = document.getElementById('header-profile-name');
                if (headerName) headerName.textContent = name;
                const dropdownName = document.getElementById('dropdown-profile-name');
                if (dropdownName) dropdownName.textContent = name;
            }
            if (email) {
                const sidebarEmail = document.getElementById('sidebar-profile-email');
                if (sidebarEmail) sidebarEmail.textContent = email;
                const dropdownEmail = document.getElementById('dropdown-profile-email');
                if (dropdownEmail) dropdownEmail.textContent = email;
            }

            // Also ensure current tab doesn't reset to About after update
            const desired = getStoredProfileTab();
            if (desired) normalizeProfileTabs(desired);
        });
    });

    // NOTE: We intentionally do NOT hook morph.updated a second time here.

    // Alpine.js data function for institute basic info form
    window.instituteBasicInfoForm = function () {
        const initial = @js([
            'institute_name' => $institute->instituteName ?? null,
            'institute_address' => $institute->PostalAddress ?? null,
            'principal_name' => $institute->principalName ?? null,
            'principal_email' => $institute->email ?? null,
            'principal_cnic' => $institute->principalCnic ?? null,
            'principal_mobile' => $institute->principalPhone ?? null,
            'focal_person_name' => $institute->principalName ?? null,
            'focal_person_email' => $institute->email ?? null,
            'focal_person_phone' => $institute->phone ?? null,
            'focal_person_mobile' => $institute->principalPhone ?? null,
            'head_of_institute_name' => $institute->head_of_institute_name ?? null,
            'head_of_institute_mobile' => $institute->head_of_institute_mobile ?? null,
            'head_of_institute_telephone' => $institute->head_of_institute_telephone ?? null,
            'head_of_institute_address' => $institute->head_of_institute_address ?? null,
            'fax_no' => $institute->fax_no ?? null,
        ]);

        return {
            // State
            isSaving: false,
            isFormValid: false,
            errors: {},
            _cleanup: null,
            _validationTimeout: null,
            data: initial,

            // Method to set saving state
            setSaving(value) {
                this.isSaving = value;
            },

            // CNIC format: xxxxx-xxxxxxx-x (13 digits) - same as stepper reusable-cnic-field
            formatCnic(digits) {
                if (!digits) return '';
                const d = String(digits).replace(/[^0-9]/g, '').substring(0, 13);
                if (d.length <= 5) return d;
                if (d.length <= 12) return d.substring(0, 5) + '-' + d.substring(5);
                return d.substring(0, 5) + '-' + d.substring(5, 12) + '-' + d.substring(12, 13);
            },
            formatPrincipalCnicInput(e) {
                const digits = String(e.target.value || '').replace(/[^0-9]/g, '').substring(0, 13);
                const formatted = this.formatCnic(digits);
                e.target.value = formatted;
                this.data.principal_cnic = formatted;
            },

            // Debounced validation (300ms delay)
            validateAllDebounced() {
                if (this._validationTimeout) {
                    clearTimeout(this._validationTimeout);
                }
                this._validationTimeout = setTimeout(() => {
                    this.validateAll();
                }, 300);
            },

            // Initialize component
            init() {
                this.isSaving = false;
                this.isFormValid = false;
                
                // Format contact numbers on initialization if they don't have dashes
                const formatContactNumber = (value, type) => {
                    if (!value) return null;
                    const digits = String(value).replace(/[^0-9]/g, '');
                    if (!digits) return null;
                    
                    if (type === 'mobile' && digits.length === 11) {
                        return digits.slice(0, 4) + '-' + digits.slice(4);
                    } else if (type === 'telephone' && digits.length === 10) {
                        return digits.slice(0, 3) + '-' + digits.slice(3);
                    }
                    return value; // Return as-is if already formatted or doesn't match expected length
                };
                
                // Format mobile numbers
                if (this.data.principal_mobile && !this.data.principal_mobile.includes('-')) {
                    this.data.principal_mobile = formatContactNumber(this.data.principal_mobile, 'mobile');
                }
                if (this.data.focal_person_mobile && !this.data.focal_person_mobile.includes('-')) {
                    this.data.focal_person_mobile = formatContactNumber(this.data.focal_person_mobile, 'mobile');
                }
                if (this.data.head_of_institute_mobile && !this.data.head_of_institute_mobile.includes('-')) {
                    this.data.head_of_institute_mobile = formatContactNumber(this.data.head_of_institute_mobile, 'mobile');
                }
                
                // Format telephone numbers
                if (this.data.focal_person_phone && !this.data.focal_person_phone.includes('-')) {
                    this.data.focal_person_phone = formatContactNumber(this.data.focal_person_phone, 'telephone');
                }
                if (this.data.head_of_institute_telephone && !this.data.head_of_institute_telephone.includes('-')) {
                    this.data.head_of_institute_telephone = formatContactNumber(this.data.head_of_institute_telephone, 'telephone');
                }
                // Format Principal CNIC as xxxxx-xxxxxxx-x if 13 digits without dashes
                if (this.data.principal_cnic && !this.data.principal_cnic.includes('-')) {
                    const cnicDigits = String(this.data.principal_cnic).replace(/[^0-9]/g, '');
                    if (cnicDigits.length === 13) {
                        this.data.principal_cnic = this.formatCnic(cnicDigits);
                    }
                }
                
                this.$nextTick(() => {
                    const form = document.getElementById('institute-basic-info-form');
                    if (!form) return;

                    const inputHandler = () => this.validateAllDebounced();
                    const blurHandler = () => this.validateAll();
                    
                    form.addEventListener('input', inputHandler, true);
                    form.addEventListener('change', inputHandler, true);
                    form.addEventListener('blur', blurHandler, true);
                    
                    // Listen to component-level validation events
                    const contactHandler = (e) => {
                        const { field, isValid, message } = e.detail;
                        if (!isValid && message) {
                            this.setError(field, message);
                        } else {
                            delete this.errors[field];
                        }
                        this.applyErrorStyles();
                        this.isFormValid = Object.keys(this.errors).length === 0;
                    };
                    form.addEventListener('contact-number-validated', contactHandler, true);
                    
                    // Store cleanup function
                    this._cleanup = () => {
                        form.removeEventListener('input', inputHandler, true);
                        form.removeEventListener('change', inputHandler, true);
                        form.removeEventListener('blur', blurHandler, true);
                        form.removeEventListener('contact-number-validated', contactHandler, true);
                        
                        if (this._validationTimeout) {
                            clearTimeout(this._validationTimeout);
                            this._validationTimeout = null;
                        }
                    };

                    // Initial validation
                    this.$nextTick(() => {
                        this.$nextTick(() => {
                            this.validateAll();
                        });
                    });
                });
            },

            // Cleanup method
            $destroy() {
                if (this._cleanup) {
                    this._cleanup();
                    this._cleanup = null;
                }
            },

            // Validation helper methods
            setError(field, message) {
                if (message) {
                    this.errors[field] = message;
                } else {
                    delete this.errors[field];
                }
            },

            getValue(name) {
                // Use data object if available, otherwise fallback to form element
                if (this.data && this.data.hasOwnProperty(name)) {
                    return (this.data[name] ?? '').toString().trim();
                }
                const el = document.querySelector(`[name="${name}"]`);
                return el ? (el.value ?? '').toString().trim() : '';
            },

            // Client-side validation
            validateAll() {
                this.errors = {};

                // Helper function for required text fields
                const requiredText = (field, label, extra = null) => {
                    const v = this.getValue(field);
                    if (!v) {
                        this.setError(field, `${label} is required.`);
                        return;
                    }
                    if (extra) extra(v);
                };

                // Validate institute name (required)
                requiredText('institute_name', 'Institute Name', (v) => {
                    if (v.length > 255) {
                        this.setError('institute_name', 'Institute Name must be at most 255 characters.');
                    }
                });

                // Validate email fields
                const focalEmail = this.getValue('focal_person_email');
                if (focalEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(focalEmail)) {
                    this.setError('focal_person_email', 'Focal Person Email must be valid.');
                }
                const principalEmail = this.getValue('principal_email');
                if (principalEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(principalEmail)) {
                    this.setError('principal_email', 'Principal Email must be valid.');
                }

                // Principal CNIC: optional; if provided, must be 13 digits (with or without dashes)
                const principalCnic = this.getValue('principal_cnic');
                if (principalCnic) {
                    const digits = principalCnic.replace(/[^0-9]/g, '');
                    if (digits.length !== 13) {
                        this.setError('principal_cnic', 'Principal CNIC must be 13 digits (e.g. 35201-1234567-1).');
                    }
                }

                // Validate address fields (max length)
                const headAddress = this.getValue('head_of_institute_address');
                if (headAddress && headAddress.length > 500) {
                    this.setError('head_of_institute_address', 'Head of Institute Address must be at most 500 characters.');
                }

                // Note: Contact number validation is handled by reusable-contact-number component
                // It emits 'contact-number-validated' events which we listen to

                this.applyErrorStyles();
                this.isFormValid = Object.keys(this.errors).length === 0;
                return this.isFormValid;
            },

            // Apply error styles to form fields
            applyErrorStyles() {
                const form = document.getElementById('institute-basic-info-form');
                if (!form) return;

                // Clear ALL previous error UI
                form.querySelectorAll('.js-client-invalid').forEach(el => {
                    el.classList.remove('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                });
                form.querySelectorAll('[data-client-error-for]').forEach(el => {
                    el.textContent = '';
                });

                // Apply current errors
                for (const [field, message] of Object.entries(this.errors)) {
                    const input = form.querySelector(`[name="${field}"]`);
                    if (!input) continue;

                    input.classList.add('js-client-invalid', 'border-danger', 'ring-2', 'ring-red-500');
                    
                    const container = input.parentElement;
                    if (container) {
                        let errorDiv = container.querySelector(`[data-client-error-for="${field}"]`);
                        if (!errorDiv) {
                            errorDiv = document.createElement('div');
                            errorDiv.setAttribute('data-client-error-for', field);
                            errorDiv.className = 'text-danger text-sm mt-1 block font-medium';
                            container.appendChild(errorDiv);
                        }
                        errorDiv.textContent = message;
                    }
                }
            },

            // Save function
            async saveInstituteInfo() {
                if (this.isSaving || !this.isFormValid) return;
                
                // Run validation one more time
                if (!this.validateAll()) {
                    return;
                }

                this.setSaving(true);

                try {
                    const form = document.getElementById('institute-basic-info-form');
                    if (!form) return;

                    // Helper function to extract digits from formatted values
                    const extractDigits = (value) => {
                        return String(value || '').replace(/[^0-9]/g, '');
                    };

                    // Create FormData from Alpine.js data object
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const fd = new FormData();
                    
                    // Use the data object instead of form values
                    for (const [key, value] of Object.entries(this.data)) {
                        // For masked fields (mobile, telephone), extract digits
                        if (key.includes('mobile') || key.includes('phone') || key.includes('telephone')) {
                            fd.append(key, extractDigits(value || ''));
                        } else {
                            fd.append(key, value || '');
                        }
                    }

                    // Send AJAX request
                    const res = await fetch(@js(route('admin.profile.update-institute-basic-info')), {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                            ...(csrf ? { 'X-CSRF-TOKEN': csrf } : {})
                        },
                        body: fd,
                    });

                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        // Map server errors back to field-level UI
                        if (data?.errors) {
                            const mapped = {};
                            for (const [k, v] of Object.entries(data.errors)) {
                                mapped[k] = Array.isArray(v) ? v[0] : String(v);
                            }
                            this.errors = mapped;
                            this.applyErrorStyles();
                            this.isFormValid = false;
                            
                            // Re-run validation after a short delay
                            setTimeout(() => {
                                this.validateAll();
                            }, 100);
                        }
                        return;
                    }

                    // Success - show alert and reload page to show updated data
                    if (data?.ok) {
                        // Dispatch success event or show alert
                        window.location.reload();
                    }
                } catch (error) {
                    console.error('Error saving institute info:', error);
                    this.setError('_general', 'An error occurred while saving. Please try again.');
                } finally {
                    this.setSaving(false);
                }
            }
        };
    };

    // CNIC auto-formatting for assessor profile
    document.addEventListener('livewire:navigated', () => {
        const cnicInput = document.getElementById('assessor_cnic');
        if (cnicInput) {
            cnicInput.addEventListener('input', function (e) {
                let value = e.target.value.replace(/-/g, '');
                let formattedValue = '';

                if (value.length > 0) {
                    formattedValue = value.substring(0, 5);
                }
                if (value.length > 5) {
                    formattedValue += '-' + value.substring(5, 12);
                }
                if (value.length > 12) {
                    formattedValue += '-' + value.substring(12, 13);
                }
                e.target.value = formattedValue;
            });
        }
    });

    // Re-initialize date pickers when Edit Profile modal is shown
    function reinitDatePickers() {
        const editProfileContainer = document.getElementById('edit-profile-modal');
        if (!editProfileContainer || editProfileContainer.classList.contains('hidden')) return;

        setTimeout(() => {
            const dateInputs = editProfileContainer.querySelectorAll('input[type="text"][id^="date_"]');
            dateInputs.forEach((input) => {
                if (typeof flatpickr !== 'undefined' && !input._flatpickr && input.offsetParent !== null) {
                    // Try to access Alpine component's init method
                    try {
                        const alpineData = Alpine.$data(input);
                        if (alpineData && typeof alpineData.init === 'function') {
                            alpineData.init();
                        }
                    } catch (e) {
                        // If Alpine access fails, try direct initialization
                        if (typeof flatpickr !== 'undefined') {
                            try {
                                const wireModel = input.getAttribute('wire:model.defer') || input.getAttribute('wire:model');
                                flatpickr(input, {
                                    dateFormat: 'd-m-Y',
                                    altInput: false,
                                    allowInput: true,
                                    maxDate: 'today',
                                    onChange: (selectedDates, dateStr) => {
                                        input.value = dateStr;
                                        input.dispatchEvent(new Event('input', { bubbles: true }));
                                        input.dispatchEvent(new Event('change', { bubbles: true }));
                                        if (wireModel && window.Livewire) {
                                            const componentEl = input.closest('[wire\\:id]');
                                            if (componentEl) {
                                                const componentId = componentEl.getAttribute('wire:id');
                                                const component = window.Livewire.find(componentId);
                                                if (component) {
                                                    component.set(wireModel, dateStr, false);
                                                }
                                            }
                                        }
                                    }
                                });
                            } catch (err) {
                                console.warn('Could not initialize flatpickr:', err);
                            }
                        }
                    }
                }
            });
        }, 150);
    }

    // Watch for Edit Profile modal visibility (for date picker reinit)
    document.addEventListener('DOMContentLoaded', () => {
        const editProfileModal = document.getElementById('edit-profile-modal');
        if (editProfileModal) {
            const observer = new MutationObserver(() => {
                if (!editProfileModal.classList.contains('hidden')) {
                    reinitDatePickers();
                }
            });
            observer.observe(editProfileModal, {
                attributes: true,
                attributeFilter: ['class']
            });
        }

        // Listen for About tab button clicks
        const aboutTabButtons = document.querySelectorAll('[data-hs-tab="#profile-about-tab-pane"]');
        aboutTabButtons.forEach(button => {
            button.addEventListener('click', () => {
                storeProfileTab('#profile-about-tab-pane');
                normalizeProfileTabs('#profile-about-tab-pane');
            });
        });

        // Also run on Livewire navigation
        document.addEventListener('livewire:navigated', () => {
            setTimeout(reinitDatePickers, 300);
        });

        // On first load, restore the last active tab (if any) and normalize classes.
        const desired = getStoredProfileTab();
        if (desired) {
            normalizeProfileTabs(desired);
            queuePrelineInit('DOMContentLoaded-restore');
        } else {
            storeProfileTab('#profile-about-tab-pane');
        }
    });
</script>
@endpush
