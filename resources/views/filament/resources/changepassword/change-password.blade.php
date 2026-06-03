@push('styles')
<style>
    img.h-24.w-auto.object-contain.opacity-90 {
        height: 60px;
    }

    .change-password-field input::-ms-reveal { display: none !important; }
    .change-password-field input::-ms-clear { display: none !important; }
    .change-password-field .change-password-input {
        height: 46px !important;
        min-height: 46px !important;
        padding: 0 2.75rem 0 14px !important;
        border-radius: 8px !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease !important;
    }
</style>
@endpush
<div class="main-content app-content">
    <div class="container-fluid">
        <x-reusable-page-breadcrumb :current="'Change Password'" class="mb-2" />

        <div class="grid grid-cols-12 gap-x-6">
            <div class="xl:col-span-12 col-span-12">
                <div class="box profile-card">
                    <div class="profile-banner-img relative flex items-center justify-center">
                        <div class="flex items-center justify-center profile-banner-logo-badge relative z-10">
                            <img src="{{ asset('images/navttclogo.png') }}" alt="NAVTTC Logo" class="h-24 w-auto object-contain opacity-90">
                        </div>
                    </div>
                    <div class="box-body pb-0 relative">
                        <div class="grid grid-cols-12 sm:gap-x-6 profile-content">
                            <div class="xl:col-span-3 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10">
                                        <div class="text-center" wire:key="profile-picture-wrapper-change-password-{{ Auth::id() }}">
                                            <span class="avatar avatar-xxl avatar-rounded">
                                                @php
                                                    $profilePic = Auth::user()?->profile_picture;
                                                    $avatarSrc = $profilePic
                                                        ? asset('storage/' . $profilePic)
                                                        : asset('images/no-image.png');
                                                @endphp
                                                <img
                                                    src="{{ $avatarSrc }}"
                                                    alt="Profile Picture"
                                                    class="object-contain w-full h-full"
                                                    onerror="this.onerror=null; this.src='{{ asset('images/no-image.png') }}';"
                                                >
                                            </span>
                                            <h5 class="font-semibold mb-1">{{ Auth::user()->name ?? 'User' }}</h5>
                                            <span class="block font-medium text-textmuted dark:text-textmuted/50 mb-2">{{ Auth::user()->username ?? '' }}</span>
                                            <p class="text-xs mb-0 text-textmuted dark:text-textmuted/50">
                                                <span><i class="ri-mail-line me-1 align-middle"></i>{{ Auth::user()->email ?? '' }}</span>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="p-4 pb-1 flex flex-wrap justify-between">
                                        <div class="font-medium text-[15px] text-primary">
                                            Security Info :
                                        </div>
                                    </div>
                                    <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10 p-0">
                                        <ul class="ti-list-group list-group-flush !border-0">
                                            <li class="ti-list-group-item pt-2 border-0">
                                                <div>
                                                    <span class="font-medium me-2">Account Status :</span>
                                                    @php
                                                        $approve = Auth::user()->approve ?? null;
                                                        $isApproved = $approve !== null ? (int) $approve === 1 : (int) (Auth::user()->status ?? 1) === 1;
                                                        $statusLabel = $approve !== null
                                                            ? ($isApproved ? 'Approved' : 'Pending')
                                                            : ($isApproved ? 'Active' : 'Inactive');
                                                        $statusClass = $isApproved ? 'bg-success' : ($approve !== null ? 'bg-warning' : 'bg-secondary');
                                                    @endphp
                                                    <span class="badge {{ $statusClass }}">{{ $statusLabel }}</span>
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

                            <div class="xl:col-span-9 col-span-12">
                                <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                    <div class="box-body">
                                        <ul class="ti-list-group list-group-flush border rounded-3">
                                            <li class="ti-list-group-item p-4">
                                                @if(!empty($alertMessage))
                                                    <div class="mb-3">
                                                        <x-alert
                                                            type="{{ $alertType ?? '' }}"
                                                            message="{{ $alertMessage ?? '' }}"
                                                            :dismissible="true"
                                                            :autoDismiss="true"
                                                        />
                                                    </div>
                                                @endif

                                                <span class="font-medium text-[15px] block mb-3">
                                                    <i class="ti ti-key me-2"></i>Change Your Password
                                                </span>
                                                <p class="text-textmuted dark:text-textmuted/50 mb-4">
                                                    For your security, please enter your current password and choose a new strong password.
                                                </p>
                                                <form wire:submit.prevent="updatePassword">
                                                    <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 items-center">
                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">Current Password <span class="text-danger">*</span></span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12 change-password-field">
                                                            <div class="relative">
                                                                <input
                                                                    type="password"
                                                                    class="form-control change-password-input w-full @error('current_password') border-danger ring-2 ring-red-500 @enderror"
                                                                    id="current_password"
                                                                    wire:model.defer="current_password"
                                                                    placeholder="Enter current password"
                                                                    required
                                                                >
                                                                <button
                                                                    type="button"
                                                                    tabindex="-1"
                                                                    aria-label="Toggle password visibility"
                                                                    class="toggle-password absolute end-3 top-1/2 z-10 -translate-y-1/2 border-0 bg-transparent p-1 text-[rgb(110,130,159)] hover:text-defaulttextcolor focus:outline-none"
                                                                    data-target="current_password"
                                                                >
                                                                    <i class="pointer-events-none text-xl leading-none align-middle ti ti-eye"></i>
                                                                </button>
                                                            </div>
                                                            @error('current_password')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">New Password <span class="text-danger">*</span></span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12 change-password-field">
                                                            <div class="relative">
                                                                <input
                                                                    type="password"
                                                                    class="form-control change-password-input w-full @error('new_password') border-danger ring-2 ring-red-500 @enderror"
                                                                    id="new_password"
                                                                    wire:model.defer="new_password"
                                                                    placeholder="Enter new password"
                                                                    required
                                                                >
                                                                <button
                                                                    type="button"
                                                                    tabindex="-1"
                                                                    aria-label="Toggle password visibility"
                                                                    class="toggle-password absolute end-3 top-1/2 z-10 -translate-y-1/2 border-0 bg-transparent p-1 text-[rgb(110,130,159)] hover:text-defaulttextcolor focus:outline-none"
                                                                    data-target="new_password"
                                                                >
                                                                    <i class="pointer-events-none text-xl leading-none align-middle ti ti-eye"></i>
                                                                </button>
                                                            </div>
                                                            @error('new_password')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>

                                                        <div class="xl:col-span-3 col-span-12">
                                                            <div class="leading-none">
                                                                <span class="font-medium">Confirm New Password <span class="text-danger">*</span></span>
                                                            </div>
                                                        </div>
                                                        <div class="xl:col-span-9 col-span-12 change-password-field">
                                                            <div class="relative">
                                                                <input
                                                                    type="password"
                                                                    class="form-control change-password-input w-full @error('new_password_confirmation') border-danger ring-2 ring-red-500 @enderror"
                                                                    id="new_password_confirmation"
                                                                    wire:model.defer="new_password_confirmation"
                                                                    placeholder="Confirm new password"
                                                                    required
                                                                >
                                                                <button
                                                                    type="button"
                                                                    tabindex="-1"
                                                                    aria-label="Toggle password visibility"
                                                                    class="toggle-password absolute end-3 top-1/2 z-10 -translate-y-1/2 border-0 bg-transparent p-1 text-[rgb(110,130,159)] hover:text-defaulttextcolor focus:outline-none"
                                                                    data-target="new_password_confirmation"
                                                                >
                                                                    <i class="pointer-events-none text-xl leading-none align-middle ti ti-eye"></i>
                                                                </button>
                                                            </div>
                                                            @error('new_password_confirmation')
                                                                <div class="text-danger small mt-1">{{ $message }}</div>
                                                            @enderror
                                                        </div>
                                                    </div>
                                                    <div class="flex flex-wrap justify-start gap-2 mt-4">
                                                        <button
                                                            type="submit"
                                                            class="ti-btn ti-btn-sm ti-btn-primary btn-wave waves-effect waves-light"
                                                            wire:loading.attr="disabled"
                                                            wire:target="updatePassword"
                                                        >
                                                            <span wire:loading.remove wire:target="updatePassword">
                                                                <i class="ti ti-device-floppy me-2"></i>Update Password
                                                            </span>
                                                            <span wire:loading wire:target="updatePassword">
                                                                <i class="ti ti-loader-2 me-2 animate-spin"></i>Updating...
                                                            </span>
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
    </div>
</div>

@push('scripts')
<script>
    (function () {
        if (window.__changePasswordToggleBound) return;
        window.__changePasswordToggleBound = true;

        document.addEventListener('click', function (event) {
            const button = event.target.closest('.toggle-password');
            if (!button) return;

            const targetId = button.getAttribute('data-target');
            if (!targetId) return;

            const passwordInput = document.getElementById(targetId);
            const icon = button.querySelector('i');
            if (!passwordInput || !icon) return;

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('ti-eye');
                icon.classList.add('ti-eye-off');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('ti-eye-off');
                icon.classList.add('ti-eye');
            }
        });
    })();
</script>
@endpush
