<div class="main-content app-content">
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2">
            <div>
                <nav>
                    <ol class="breadcrumb mb-1">
                        <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Change Password</li>
                    </ol>
                </nav>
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
                            <i class="ti ti-key text-6xl text-primary opacity-90"></i>
                        </div>
                    </div>
                    <div class="box-body pb-0 relative">
                        <div class="grid grid-cols-12 sm:gap-x-6 profile-content">
                            <!-- Left Sidebar - Security Info -->
                            <div class="xl:col-span-3 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10">
                                        <div class="text-center">
                                            <span class="avatar avatar-xxl avatar-rounded online">
                                                <i class="ti ti-shield-lock text-4xl text-primary"></i>
                                            </span>
                                            <h5 class="font-semibold mb-1">{{ Auth::user()->name ?? 'User' }}</h5>
                                            <span class="block font-medium text-textmuted dark:text-textmuted/50 mb-2">{{ Auth::user()->username ?? '' }}</span>
                                            <p class="text-xs mb-0 text-textmuted dark:text-textmuted/50">
                                                <span><i class="ri-mail-line me-1 align-middle"></i>{{ Auth::user()->email ?? '' }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="p-4 pb-1 flex flex-wrap justify-between">
                                        <div class="font-medium text-[15px] text-primarytint1color">
                                            Security Info :
                                        </div>
                                    </div>
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10 p-0">
                                        <ul class="ti-list-group list-group-flush !border-0">
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div>
                                                    <span class="font-medium me-2">Account Status :</span>
                                                    @php
                                                        $isApproved = Auth::user()->approve == 1;
                                                    @endphp
                                                    <span class="badge {{ $isApproved ? 'bg-success' : 'bg-warning' }}">
                                                        {{ $isApproved ? 'Approved' : 'Pending' }}
                                                    </span>
                                                </div>
                                            </li>
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div>
                                                    <span class="font-medium me-2">Last Updated :</span>
                                                    <span class="text-textmuted dark:text-textmuted/50">
                                                        {{ Auth::user()->updated_at ? Auth::user()->updated_at->format('M d, Y') : 'N/A' }}
                                                    </span>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Content - Password Change Form -->
                            <div class="xl:col-span-9 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body">
                                        <ul class="ti-list-group list-group-flush border rounded-3">
                                            <li class="ti-list-group-item p-4">
                                                <span class="font-medium text-[15px] block mb-3">
                                                    <i class="ti ti-key me-2"></i>Change Your Password
                                                </span>
                                                <p class="text-textmuted dark:text-textmuted/50 mb-4">
                                                    For your security, please enter your current password and choose a new strong password.
                                                </p>
                                                <form wire:submit.prevent="updatePassword">
                                                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 items-center">
                                                        <!-- Current Password -->
                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">Current Password <span class="text-danger">*</span> </span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12">
                                                            <div class="input-group">
                                                                <span class="input-group-text"><i class="ti ti-lock"></i></span>
                                                                <input 
                                                                    type="password" 
                                                                    class="form-control" 
                                                                    id="current_password" 
                                                                    wire:model="current_password"
                                                                    placeholder="Enter current password"
                                                                    required
                                                                >
                                                                <span class="input-group-text toggle-password" data-target="current_password" style="cursor: pointer;">
                                                                    <i class="ti ti-eye"></i>
                                                                </span>
                                                            </div>
                                                            @error('current_password')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <!-- New Password -->
                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">New Password <span class="text-danger">*</span> </span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12">
                                                            <div class="input-group">
                                                                <span class="input-group-text"><i class="ti ti-lock"></i></span>
                                                                <input 
                                                                    type="password" 
                                                                    class="form-control" 
                                                                    id="new_password" 
                                                                    wire:model="new_password"
                                                                    placeholder="Enter new password"
                                                                    required
                                                                >
                                                                <span class="input-group-text toggle-password" data-target="new_password" style="cursor: pointer;">
                                                                    <i class="ti ti-eye"></i>
                                                                </span>
                                                            </div>
                                                            @error('new_password')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <!-- Confirm New Password -->
                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">Confirm New Password <span class="text-danger">*</span> </span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12">
                                                            <div class="input-group">
                                                                <span class="input-group-text"><i class="ti ti-lock"></i></span>
                                                                <input 
                                                                    type="password" 
                                                                    class="form-control" 
                                                                    id="new_password_confirmation" 
                                                                    wire:model="new_password_confirmation"
                                                                    placeholder="Confirm new password"
                                                                    required
                                                                >
                                                                <span class="input-group-text toggle-password" data-target="new_password_confirmation" style="cursor: pointer;">
                                                                    <i class="ti ti-eye"></i>
                                                                </span>
                                                            </div>
                                                            @error('new_password_confirmation')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                    <div class="flex justify-start gap-2 mt-4">
                                                        <button type="submit" class="ti-btn ti-btn-sm ti-btn-primary btn-wave">
                                                            <i class="ti ti-device-floppy me-2"></i>Update Password
                                                        </button>
                                                    </div>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- End:: row-1 -->
    </div>
</div>

@push('scripts')
<script>
    // Toggle password visibility
    document.addEventListener('DOMContentLoaded', function() {
        const toggleButtons = document.querySelectorAll('.toggle-password');
        
        toggleButtons.forEach(button => {
            button.addEventListener('click', function() {
                const targetId = this.getAttribute('data-target');
                const passwordInput = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (passwordInput && icon) {
                    if (passwordInput.type === 'password') {
                        passwordInput.type = 'text';
                        icon.classList.remove('ti-eye');
                        icon.classList.add('ti-eye-off');
                    } else {
                        passwordInput.type = 'password';
                        icon.classList.remove('ti-eye-off');
                        icon.classList.add('ti-eye');
                    }
                }
            });
        });
    });
</script>
@endpush

