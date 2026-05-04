@push('styles')
<style>
    html, body {
        height: 100%;
        margin: 0;
        padding: 0;
        overflow-x: hidden;
    }
    .fi-simple-main-ctn,
    .fi-simple-main,
    .fi-simple-layout {
        height: 100vh !important;
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .authentication-cover-main {
        height: 100vh !important;
        overflow: hidden !important;
    }

    .authentication-cover {
        position: relative;
        overflow: hidden;
    }

    .authentication-cover::after {
        content: '';
        position: absolute;
        inset: -20px;
        background-image: url('{{ asset('images/navttcside.png') }}');
        background-position: center center;
        background-size: cover;
        background-repeat: no-repeat;
        filter: blur(3px);
        z-index: 0;
    }

    .authentication-cover::before {
        content: '';
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.4);
        z-index: 1;
    }

    .authentication-cover > * {
        position: relative;
        z-index: 2;
    }

    .authentication-cover h3,
    .authentication-cover h6,
    .authentication-cover p,
    .authentication-cover .text-white {
        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.5), 0 2px 8px rgba(0, 0, 0, 0.4);
    }

    @media (max-width: 991px) {
        html, body {
            height: auto !important;
            overflow-x: hidden !important;
            overflow-y: auto !important;
        }
        .fi-simple-main-ctn,
        .fi-simple-main,
        .fi-simple-layout {
            height: auto !important;
            min-height: 100vh !important;
        }
        .authentication-cover-main {
            height: auto !important;
            min-height: 100vh !important;
            overflow: visible !important;
        }
        .authentication-cover-main .grid {
            height: auto !important;
        }
        .authentication-cover-main .grid > div {
            height: auto !important;
            min-height: auto !important;
            overflow: visible !important;
        }
    }
    
    .form-select {
        white-space: nowrap;
        overflow: visible;
        text-overflow: ellipsis;
        padding-right: 2.5rem !important;
    }
    
    .form-select option {
        white-space: normal;
        padding: 0.5rem;
    }
    
    .form-control {
        width: 100%;
        min-width: 0;
    }
    
    select.form-select {
        text-overflow: ellipsis;
        overflow: hidden;
    }
    
    select.form-select:focus {
        overflow: visible;
    }
    
    .box-body {
        position: relative;
        z-index: 1;
    }
</style>
@endpush

<div class="authentication authentication-cover-main mx-0">
    <div class="grid grid-cols-12 gap-0 h-full">
        <!-- Left Panel - Register Form -->
        <div class="lg:col-span-6 col-span-12 bg-white dark:bg-bodybg h-auto lg:h-screen overflow-visible lg:overflow-y-auto">
            <div class="flex items-center justify-center min-h-auto lg:min-h-screen py-4 sm:py-6 lg:py-8 px-2 sm:px-4">
                <div class="w-full max-w-[700px] my-auto lg:my-auto">
                    <div class="box border border-defaultborder dark:border-defaultborder/10">
                        <div class="box-body p-4 sm:p-6 lg:p-[3rem]">
                            <!-- Header (logo as on login page) -->
                            <div class="text-center mb-6">
                                <div class="flex flex-col items-center gap-2">
                                    <div class="flex items-center justify-center">
                                        <img src="{{ asset('images/navttclogo.png') }}" alt="NAVTTC Logo" class="flex-shrink-0" style="width: 115px;">
                                    </div>
                                    <h3 class="h5 mb-2 text-center text-defaulttextcolor dark:text-defaulttextcolor font-bold">Register Institute</h3>
                                </div>
                                <p class="mb-4 text-textmuted dark:text-textmuted/50 opacity-70 font-normal text-center text-sm sm:text-base">
                                    Register as a recognized Training Institute in Pakistan<br>
                                    <span class="font-normal">پاکستان میں ایک تسلیم شدہ تربیتی ادارے کے طور پر رجسٹر کریں</span>
                                </p>
                            </div>

                            <form wire:submit.prevent="register" id="registerForm" autocomplete="off">
                                <!-- Institute Information -->
                                <div class="mb-4">
                                    <h6 class="mb-3 text-defaulttextcolor font-semibold">Institute Information</h6>
                                    
                                    <div class="grid grid-cols-12 gap-x-4 gap-y-4">
                                        <!-- Private / Public Institute Registration -->
                                        <div class="xl:col-span-12 col-span-12">
                                            <label class="ti-form-label">
                                                Institute Type <span class="text-danger">*</span>
                                            </label>
                                            <div class="flex flex-wrap gap-x-6 gap-y-2 mt-2">
                                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                                    <input type="radio" name="institute_type" value="Private" wire:model="institute_type"
                                                           class="form-check-input border-defaultborder dark:border-defaultborder/50 text-primary focus:ring-primary/20">
                                                    <span class="text-defaulttextcolor dark:text-white">Private</span>
                                                </label>
                                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                                    <input type="radio" name="institute_type" value="Government" wire:model="institute_type"
                                                           class="form-check-input border-defaultborder dark:border-defaultborder/50 text-primary focus:ring-primary/20">
                                                    <span class="text-defaulttextcolor dark:text-white">Government</span>
                                                </label>
                                            </div>
                                            @error('institute_type')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <x-reusable-text-field
                                            wireModel="instituteName"
                                            label="Complete Name of Center (Institute Name)"
                                            :required="true"
                                            placeholder="Enter your institute name"
                                            colSpan="xl:col-span-12 col-span-12"
                                            type="text"
                                        />

                                        <!-- Province Dropdown -->
                                        <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12">
                                            <label for="province" class="ti-form-label">Select Province</label>
                                            <x-reusable-dropdown
                                                :options="$this->getProvinces()"
                                                valueField="id"
                                                displayField="name"
                                                wireModel="province"
                                                :reactive="true"
                                                placeholder="Select Province"
                                                searchPlaceholder="Search province..."
                                                :required="false"
                                                errorKey="province"
                                            />
                                            @error('province')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <!-- District Dropdown -->
                                        <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12" wire:key="district-dropdown-{{ $province ?? 'none' }}">
                                            <label for="district" class="ti-form-label">Select District <span class="text-danger">*</span></label>
                                            <div wire:loading.class="opacity-60 pointer-events-none" wire:target="province">
                                                <x-reusable-dropdown
                                                    :options="$districts"
                                                    valueField="id"
                                                    displayField="name"
                                                    wireModel="district"
                                                    :reactive="true"
                                                    placeholder="Select District"
                                                    searchPlaceholder="Search district..."
                                                    :required="false"
                                                    errorKey="district"
                                                    :disabled="empty($province) || empty($districts) || count($districts) == 0"
                                                />
                                            </div>
                                            <div wire:loading wire:target="province" class="flex items-center gap-2 mt-2 text-sm text-primary">
                                                <i class="ri-loader-2-fill animate-spin text-base"></i>
                                                <span>Loading districts...</span>
                                            </div>
                                            @error('district')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            @if(empty($province))
                                                <p class="mt-2 text-xs text-muted flex items-center gap-1" role="status">
                                                    <i class="ri-information-line text-base"></i>
                                                    Please select a province first to load districts.
                                                </p>
                                            @endif
                                        </div>

                                        <!-- Tehsil Dropdown (optional) -->
                                        <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12" wire:key="tehsil-dropdown-{{ $district ?? 'none' }}">
                                            <label for="tehsil" class="ti-form-label">Select Tehsil <span class="text-textmuted text-xs font-normal">(optional)</span></label>
                                            <div wire:loading.class="opacity-60 pointer-events-none" wire:target="district">
                                                <x-reusable-dropdown
                                                    :options="$tehsils"
                                                    valueField="id"
                                                    displayField="name"
                                                    wireModel="tehsil"
                                                    :reactive="true"
                                                    placeholder="Select Tehsil"
                                                    searchPlaceholder="Search tehsil..."
                                                    :required="false"
                                                    errorKey="tehsil"
                                                    :disabled="empty($district) || empty($tehsils) || count($tehsils) == 0"
                                                />
                                            </div>
                                            <div wire:loading wire:target="district" class="flex items-center gap-2 mt-2 text-sm text-primary">
                                                <i class="ri-loader-2-fill animate-spin text-base"></i>
                                                <span>Loading tehsils...</span>
                                            </div>
                                            @error('tehsil')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                            @if(empty($district))
                                                <p class="mt-2 text-xs text-muted flex items-center gap-1" role="status">
                                                    <i class="ri-information-line text-base"></i>
                                                    Please select a district first to load tehsils.
                                                </p>
                                            @elseif(empty($tehsils) || count($tehsils) == 0)
                                                <p class="mt-2 text-xs text-muted flex items-center gap-1" role="status">
                                                    <i class="ri-information-line text-base"></i>
                                                    No tehsils listed for this district — you can continue without selecting one.
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Focal Person Details -->
                                <div class="mb-4">
                                    <h6 class="mb-3 text-defaulttextcolor font-semibold">Principal Details</h6>
                                    
                                    <div class="grid grid-cols-12 gap-x-4 gap-y-4">
                                        <x-reusable-text-field
                                            wireModel="principal_name"
                                            label="Full Name"
                                            :required="true"
                                            placeholder="Enter full name"
                                            colSpan="xl:col-span-6 col-span-12"
                                            type="text"
                                        />

                                        <x-reusable-cnic-field
                                            wireModel="principal_cnic"
                                            label="CNIC"
                                            :required="true"
                                            colSpan="xl:col-span-6 col-span-12"
                                        />

                                        <x-reusable-text-field
                                            wireModel="principal_email"
                                            label="Email"
                                            :required="true"
                                            placeholder="example@domain.com"
                                            colSpan="xl:col-span-6 col-span-12"
                                            type="email"
                                        />

                                        <x-reusable-contact-number
                                            wireModel="principal_phone"
                                            label="Phone"
                                            :required="true"
                                            type="mobile"
                                            colSpan="xl:col-span-6 col-span-12"
                                        />
                                    </div>
                                </div>

                                <!-- Credentials -->
                                <div class="mb-4">
                                    <h6 class="mb-3 text-defaulttextcolor font-semibold">Institute User Credentials</h6>
                                    
                                    <div class="grid grid-cols-12 gap-x-4 gap-y-4">
                                        <x-reusable-text-field
                                            wireModel="full_name"
                                            label="Full Name"
                                            :required="true"
                                            placeholder="Enter your full name"
                                            colSpan="xl:col-span-6 col-span-12"
                                            type="text"
                                        />

                                        <x-reusable-text-field
                                            wireModel="username"
                                            label="Username"
                                            :required="true"
                                            placeholder="Choose a username"
                                            colSpan="xl:col-span-6 col-span-12"
                                            type="text"
                                        />

                                        <x-reusable-text-field
                                            wireModel="email"
                                            label="Email"
                                            :required="true"
                                            placeholder="Enter your email"
                                            colSpan="xl:col-span-6 col-span-12"
                                            type="email"
                                        />

                                        <!-- Password Field with Show/Hide Toggle -->
                                        <div class="xl:col-span-6 col-span-12">
                                            <label for="password" class="ti-form-label">
                                                Password
                                                <span class="text-danger">*</span>
                                            </label>
                                            <div class="relative">
                                                <input 
                                                    type="password" 
                                                    class="form-control create-password-input @error('password') border-danger ring-2 ring-red-500 @enderror" 
                                                    id="password" 
                                                    wire:model="password" 
                                                    autocomplete="new-password" 
                                                    placeholder="********" 
                                                    required
                                                    style="padding: 0.6rem 0.75rem !important; padding-right: 2.5rem !important;"
                                                >
                                                <a href="javascript:void(0);" class="show-password-button text-textmuted dark:text-textmuted/50 absolute right-3 top-1/2 -translate-y-1/2" 
                                                    onclick="createpassword('password',this)" id="button-addon2">
                                                    <i class="ri-eye-off-line align-middle"></i>
                                                </a>
                                            </div>
                                            @error('password')
                                                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <!-- Confirm Password Field with Show/Hide Toggle -->
                                        <div class="xl:col-span-6 col-span-12">
                                            <label for="password_confirmation" class="ti-form-label">
                                                Confirm Password
                                                <span class="text-danger">*</span>
                                            </label>
                                            <div class="relative">
                                                <input 
                                                    type="password" 
                                                    class="form-control create-password-input @error('password_confirmation') border-danger ring-2 ring-red-500 @enderror" 
                                                    id="password_confirmation" 
                                                    wire:model="password_confirmation" 
                                                    autocomplete="new-password" 
                                                    placeholder="********" 
                                                    required
                                                    style="padding: 0.6rem 0.75rem !important; padding-right: 2.5rem !important;"
                                                >
                                                <a href="javascript:void(0);" class="show-password-button text-textmuted dark:text-textmuted/50 absolute right-3 top-1/2 -translate-y-1/2" 
                                                    onclick="createpassword('password_confirmation',this)" id="button-addon21">
                                                    <i class="ri-eye-off-line align-middle"></i>
                                                </a>
                                            </div>
                                            @error('password_confirmation')
                                                <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="grid mt-4">
                                    <button
                                        type="submit"
                                        wire:loading.attr="disabled"
                                        class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.5rem] py-2 px-4 opacity-100 disabled:opacity-60 disabled:cursor-not-allowed disabled:pointer-events-none"
                                    >
                                        <span wire:loading.remove wire:target="register" class="inline-flex items-center">
                                            Register
                                        </span>
                                        <span wire:loading wire:target="register" class="inline-flex items-center">
                                            <span class="loading me-2">
                                                <i class="ri-loader-2-fill text-[1rem] animate-spin"></i>
                                            </span>
                                            <span>Registering...</span>
                                        </span>
                                    </button>
                                </div>

                                <div class="text-center">
                                    <p class="text-textmuted dark:text-textmuted/50 mt-3 mb-0">
                                        Already have an account? 
                                        <a href="{{ url('/admin/login') }}" class="text-primary">Sign In</a>
                                    </p>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Panel - Welcome / Image Section -->
        <div class="xxl:col-span-6 xl:col-span-5 lg:col-span-12 xl:block hidden px-0">
            <div class="authentication-cover overflow-hidden h-full min-h-[50vh] xl:min-h-screen">
                <div class="aunthentication-cover-content flex items-center justify-center w-full px-6">
                    <div class="text-center max-w-xl mx-auto w-full">
                        <h3 class="text-white mb-1 font-medium">Welcome to NAVTTC Online Institute Registration Portal</h3>
                        <h6 class="text-white mb-3 font-medium" style="font-family: 'Nunito', sans-serif;">نیوٹک آن لائن رجسٹریشن پورٹل میں خوش آمدید</h6>
                        <p class="text-white mb-4 op-6">
                        Register your training institute with NAVTTC to become part of Pakistan's premier skills development network. Complete the registration process to access our comprehensive platform.
                        </p>

                        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3 sm:p-4 mb-3 text-center">
                            <p class="text-white mb-2 text-sm">
                                <i class="ri-phone-line me-2 text-[#4cc9f0]"></i>
                                Need help? Call us at <strong class="text-[#fbbf24]">0800-88866</strong>
                            </p>
                            <p class="text-white/70 text-xs mb-0">(Available: Mon - Fri, 8:30 AM - 4:30 PM)</p>
                        </div>
                        <div class="bg-white/10 backdrop-blur-sm rounded-lg p-3 sm:p-4 mb-4 text-center">
                            <p class="text-white mb-0 text-sm">
                                <i class="ri-mail-line me-2 text-[#4cc9f0]"></i>
                                Email us at <strong class="text-[#fbbf24] break-all">info.reg@navttc.gov.pk</strong>
                            </p>
                        </div>

                        <div class="mt-4">
                            <h5 class="text-white mb-3 text-base font-semibold">Institute Registration Requirements</h5>
                            <div class="bg-white p-3 rounded-lg inline-block shadow-lg mb-2">
                                @php
                                    try {
                                        $qrCodeRoute = route('filament.admin.pages.QR-instruction');
                                    } catch (\Exception $e) {
                                        $qrCodeRoute = url('/admin/QR-instruction');
                                    }
                                @endphp
                                @if(class_exists('SimpleSoftwareIO\QrCode\Facades\QrCode'))
                                    {!! \SimpleSoftwareIO\QrCode\Facades\QrCode::size(100)->errorCorrection('H')->generate($qrCodeRoute) !!}
                                @else
                                    <div class="w-[100px] h-[100px] bg-gray-200 flex items-center justify-center rounded">
                                        <span class="text-gray-500 text-xs text-center">QR Code<br>Placeholder</span>
                                    </div>
                                @endif
                            </div>
                            <p class="text-white/70 text-xs">
                                Or click
                                <a href="{{ route('filament.admin.pages.download-registration-pdf') }}"
                                class="text-[#fbbf24] ml-1 font-semibold underline hover:text-[#fbbf24]/80" target="_blank">here</a>
                                to open in a new tab.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{asset('build/assets/show-password.js')}}"></script>
@endpush
