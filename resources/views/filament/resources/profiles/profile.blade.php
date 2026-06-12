<style>
    .page {
        min-height: 95vh !important;
    }

    img.h-24.w-auto.object-contain.opacity-90 {
        height: 60px;
    }
</style>
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb :current="'Profile'" class="mb-2" />

            <x-alert
                type="{{ $alertType ?? '' }}"
                message="{{ $alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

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
                                <div class="xl:col-span-4 col-span-12">
                                    <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                        <div class="box-body border-b border-dashed border-defaultborder dark:border-defaultborder/10">
                                            <div class="text-center" wire:key="profile-picture-wrapper-{{ $existingProfilePicture ?? 'none' }}">
                                                @php
                                                    $profilePicUrl = $existingProfilePicture
                                                        ? asset('storage/' . $existingProfilePicture) . ($profilePictureVersion ? '?v=' . $profilePictureVersion : '')
                                                        : asset('images/no-image.png');
                                                @endphp
                                                <input type="file" id="avatar-profile-picture-input" accept="image/jpeg,image/jpg,image/png,image/webp" class="hidden" aria-hidden="true">
                                                <button type="button" onclick="document.getElementById('avatar-profile-picture-input').click()" class="relative inline-block focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 rounded-full" aria-label="Change profile picture">
                                                    <span class="avatar avatar-xxl avatar-rounded" wire:ignore>
                                                        <img src="{{ $profilePicUrl }}" alt="Profile Picture" id="sidebar-profile-picture" data-profile-picture class="object-contain w-full h-full" onerror="this.onerror=null; this.src='{{ asset('images/no-image.png') }}';">
                                                    </span>
                                                    <span class="absolute bottom-0 right-0 flex h-8 w-8 items-center justify-center rounded-full bg-blue-500 text-white shadow ring-2 ring-white dark:ring-defaultborder" title="Change profile picture">
                                                        <i class="ri-camera-line text-base"></i>
                                                    </span>
                                                </button>
                                                <div id="avatar-upload-error" class="text-danger text-xs mt-2 hidden"></div>
                                                @error('profilePicture')
                                                    <div class="text-danger text-xs mt-2">{{ $message }}</div>
                                                @enderror
                                                <h5 class="font-semibold mb-1" id="sidebar-profile-name">{{ $name ?: Auth::user()->name ?? 'User' }}</h5>
                                                <span class="block font-medium text-textmuted dark:text-textmuted/50 mb-2" id="sidebar-profile-username">{{ $username ?: Auth::user()->username ?? '' }}</span>
                                                <p class="text-xs mb-0 text-textmuted dark:text-textmuted/50">
                                                    <span><i class="ri-mail-line me-1 align-middle"></i><span id="sidebar-profile-email">{{ $email ?: Auth::user()->email ?? '' }}</span></span>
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
                                                    <div><span class="font-medium me-2">User Name :</span><span class="text-textmuted dark:text-textmuted/50">{{ $name ?: 'N/A' }}</span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">Username :</span><span class="text-textmuted dark:text-textmuted/50">{{ $username ?: 'N/A' }}</span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">Email :</span><span class="text-textmuted dark:text-textmuted/50">{{ $email ?: 'N/A' }}</span></div>
                                                </li>
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div><span class="font-medium me-2">User Type :</span><span class="text-textmuted dark:text-textmuted/50">{{ $roleLabels ?: 'N/A' }}</span></div>
                                                </li>
                                                @if($showHrmsEmployeeDetails && $hrmsEmployee)
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2">{{ __('Employee code') }} :</span><span class="text-textmuted dark:text-textmuted/50">{{ $hrmsEmployee->employeeCode ?: 'N/A' }}</span></div>
                                                    </li>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2">{{ __('Designation') }} :</span><span class="text-textmuted dark:text-textmuted/50">{{ $hrmsEmployee->designation?->name ?? 'N/A' }}</span></div>
                                                    </li>
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div><span class="font-medium me-2">{{ __('NAVTTC role') }} :</span><span class="text-textmuted dark:text-textmuted/50">{{ $hrmsRoleLabel }}</span></div>
                                                    </li>
                                                @endif
                                                @if($linkedEmployeeLabel)
                                                    <li class="ti-list-group-item pt-2 border-0">
                                                        <div>
                                                            <span class="font-medium me-2">{{ __('HR record') }} :</span>
                                                            @if($linkedEmployeeUrl)
                                                                <a href="{{ $linkedEmployeeUrl }}" class="text-primary hover:underline">{{ $linkedEmployeeLabel }}</a>
                                                            @else
                                                                <span class="text-textmuted dark:text-textmuted/50">{{ $linkedEmployeeLabel }}</span>
                                                            @endif
                                                        </div>
                                                    </li>
                                                @endif
                                                <li class="ti-list-group-item pt-2 border-0">
                                                    <div>
                                                        <span class="font-medium me-2">Account Status :</span>
                                                        <span @class(['badge', $this->accountStatusBadgeClass])>{{ $this->accountStatusBadgeLabel }}</span>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="xl:col-span-8 col-span-12">
                                    <div class="box overflow-hidden border border-defaultborder dark:border-defaultborder/10">
                                        <div class="box-body">
                                            <ul class="nav nav-tabs tab-style-6 mb-3 p-0 flex bg-white dark:bg-bodybg flex-wrap" id="profileTab" role="tablist">
                                                <li class="nav-item" role="presentation">
                                                    <button class="nav-link w-full text-start rounded-md active" data-hs-tab="#profile-about-tab-pane" type="button" role="tab">{{ __('Account') }}</button>
                                                </li>
                                                @if($showHrmsEmployeeDetails && $hrmsEmployee)
                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link w-full text-start rounded-md" data-hs-tab="#profile-employee-tab-pane" type="button" role="tab">{{ __('Employee information') }}</button>
                                                    </li>
                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link w-full text-start rounded-md" data-hs-tab="#profile-records-tab-pane" type="button" role="tab">{{ __('My records') }}</button>
                                                    </li>
                                                @endif
                                            </ul>
                                            <div class="tab-content" id="profile-tabs">
                                                <div class="tab-pane show active p-0 border-0" id="profile-about-tab-pane" role="tabpanel">
                                                    <ul class="ti-list-group list-group-flush border rounded-3">
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3"><span class="me-1">&#10024;</span>About Info</span>
                                                            <p class="text-textmuted dark:text-textmuted/50 mb-0">
                                                                {{ __('Your login account details. Open the Employee information tab to view your full HR record.') }}
                                                            </p>
                                                        </li>
                                                        <li class="ti-list-group-item p-4">
                                                            <span class="font-medium text-[15px] block mb-3">Account Overview</span>
                                                            <div class="grid grid-cols-12 sm:gap-x-4 gap-y-3">
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primary p-1 bg-primary/10 flex-shrink-0">
                                                                            <i class="ri-user-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Full Name</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $name ?: 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-info p-1 bg-info/10 flex-shrink-0">
                                                                            <i class="ri-mail-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Email</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $email ?: 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-secondary p-1 bg-secondary/10 flex-shrink-0">
                                                                            <i class="ri-at-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Username</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $username ?: 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="xl:col-span-6 col-span-12">
                                                                    <div class="flex items-start gap-3">
                                                                        <span class="avatar avatar-sm avatar-rounded !text-primarytint3color p-1 bg-primarytint3color/10 flex-shrink-0">
                                                                            <i class="ri-shield-user-line align-middle text-[15px]"></i>
                                                                        </span>
                                                                        <div>
                                                                            <span class="font-medium text-defaulttextcolor block text-sm mb-1">Roles</span>
                                                                            <span class="text-textmuted dark:text-textmuted/50 text-sm">{{ $roleLabels ?: 'N/A' }}</span>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                                @if($showHrmsEmployeeDetails && $hrmsEmployee)
                                                    <div class="tab-pane p-0 border-0 hidden" id="profile-employee-tab-pane" role="tabpanel">
                                                        <div class="hrms-ui-ref profile-employee-details">
                                                            <x-hrms.employee-details-sections
                                                                layout="unified"
                                                                :employee="$hrmsEmployee"
                                                                :role-label="$hrmsRoleLabel"
                                                                :placement-steps="$hrmsPlacementSteps"
                                                            />
                                                        </div>
                                                    </div>
                                                    <div class="tab-pane p-0 border-0 hidden" id="profile-records-tab-pane" role="tabpanel">
                                                        <div class="hrms-ui-ref profile-employee-records p-4">
                                                            <p class="text-sm text-textmuted mb-4">{{ __('Add or update your service and training history. HR-initiated actions are shown below for reference.') }}</p>
                                                            <div class="box border border-defaultborder rounded-xl p-4 mb-4">
                                                                <h4 class="font-semibold text-[15px] mb-3">{{ __('Service records') }}</h4>
                                                                @include('filament.resources.hrms.employees.partials.service-records-repeater')
                                                            </div>
                                                            <div class="box border border-defaultborder rounded-xl p-4 mb-4">
                                                                <h4 class="font-semibold text-[15px] mb-3">{{ __('Training records') }}</h4>
                                                                @include('filament.resources.hrms.employees.partials.training-records-repeater')
                                                            </div>
                                                            <div class="flex justify-end mb-6">
                                                                <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveMyEmployeeRecords" wire:loading.attr="disabled">
                                                                    <span wire:loading.remove wire:target="saveMyEmployeeRecords">{{ __('Save records') }}</span>
                                                                    <span wire:loading wire:target="saveMyEmployeeRecords">{{ __('Saving…') }}</span>
                                                                </button>
                                                            </div>
                                                            <div class="box border border-defaultborder rounded-xl p-4">
                                                                <h4 class="font-semibold text-[15px] mb-3">{{ __('HR actions (read-only)') }}</h4>
                                                                <x-hrms.employee-record-history-tables
                                                                    :employee="$hrmsEmployee"
                                                                    :show-service-records="false"
                                                                    :show-training-records="false"
                                                                    :show-hr-actions="true"
                                                                />
                                                                @if($hrmsEmployee->disciplinaryActions->isEmpty() && $hrmsEmployee->interTransfers->isEmpty() && $hrmsEmployee->deputationPeriods->isEmpty())
                                                                    <p class="text-sm text-textmuted mb-0">{{ __('No HR actions on record.') }}</p>
                                                                @endif
                                                            </div>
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
        </div>
    </div>
</div>


@push('scripts')
<script>
    (function() {
        const PROFILE_LIVEWIRE_COMPONENT_ID = @js($this->getId());
        const DEFAULT_PROFILE_URL = @js(asset('images/no-image.png'));
        const MAX_SIZE_BYTES = 2 * 1024 * 1024;
        const ALLOWED_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
        let avatarUploadInFlight = false;

        function getProfileLivewireComponent() {
            if (typeof window.Livewire === 'undefined' || !PROFILE_LIVEWIRE_COMPONENT_ID) return null;
            return window.Livewire.find(PROFILE_LIVEWIRE_COMPONENT_ID);
        }

        function resolveProfilePictureUrl(payload) {
            if (!payload) return null;
            if (typeof payload === 'string') return payload;
            if (Array.isArray(payload)) return payload[0]?.profilePictureUrl ?? payload[0] ?? null;
            return payload.profilePictureUrl ?? null;
        }

        function setSidebarProfilePicture(url) {
            const resolved = url || DEFAULT_PROFILE_URL;
            const sidebarImg = document.getElementById('sidebar-profile-picture');
            if (sidebarImg) sidebarImg.src = resolved;
            document.querySelectorAll('[data-profile-picture]').forEach(function(el) {
                el.src = resolved;
            });
        }

        function setInlineUploadError(message) {
            const errorEl = document.getElementById('avatar-upload-error');
            if (!errorEl) return;
            if (message) {
                errorEl.textContent = message;
                errorEl.classList.remove('hidden');
            } else {
                errorEl.textContent = '';
                errorEl.classList.add('hidden');
            }
        }

        function validateProfilePictureFile(file) {
            if (!file) return 'Please select an image file.';
            if (!ALLOWED_TYPES.includes(file.type)) return 'Invalid format. Use JPG, JPEG, PNG or WEBP.';
            if (file.size > MAX_SIZE_BYTES) return 'Image must be 2MB or smaller.';
            return null;
        }

        function bindAvatarProfilePictureInput() {
            const input = document.getElementById('avatar-profile-picture-input');
            const btn = input && input.nextElementSibling;
            if (!input || input.dataset.profileBound === '1') return;
            input.dataset.profileBound = '1';

            input.addEventListener('change', function() {
                if (avatarUploadInFlight) return;

                const file = this.files && this.files[0];
                const err = validateProfilePictureFile(file);
                if (err) {
                    setInlineUploadError(err);
                    this.value = '';
                    return;
                }

                const comp = getProfileLivewireComponent();
                if (!comp) {
                    setInlineUploadError('Unable to save. Please refresh and try again.');
                    this.value = '';
                    return;
                }

                setInlineUploadError('');
                avatarUploadInFlight = true;
                if (btn) { btn.disabled = true; btn.setAttribute('aria-busy', 'true'); }
                window.dispatchEvent(new CustomEvent('loading-modal:open', { detail: { message: 'Updating profile...' } }));

                const reader = new FileReader();
                reader.onload = function(e) {
                    setSidebarProfilePicture(e.target.result);
                };
                reader.readAsDataURL(file);

                function closeModal() {
                    avatarUploadInFlight = false;
                    window.dispatchEvent(new CustomEvent('loading-modal:close'));
                    if (btn) { btn.disabled = false; btn.removeAttribute('aria-busy'); }
                    input.value = '';
                }

                comp.upload('profilePicture', file, function() {
                    comp.call('saveProfilePicture').then(function(result) {
                        const url = resolveProfilePictureUrl(result);
                        if (url) setSidebarProfilePicture(url);
                        closeModal();
                    }).catch(function() {
                        closeModal();
                        setInlineUploadError('Failed to save profile picture. Please try again.');
                    });
                }, function() {
                    closeModal();
                    setInlineUploadError('Upload failed. Please try again.');
                });
            });
        }

        function initProfilePictureHandlers() {
            bindAvatarProfilePictureInput();

            if (window.__hrmsProfilePictureHooked) return;
            window.__hrmsProfilePictureHooked = true;

            Livewire.on('profile-updated', function(payload) {
                const url = resolveProfilePictureUrl(payload);
                if (url) setSidebarProfilePicture(url);
            });
        }

        function activateProfileTab(paneId) {
            const trigger = document.querySelector('[data-hs-tab="#' + paneId + '"]');
            if (!trigger) return;
            trigger.click();
        }

        function openProfileTabFromQuery() {
            const tab = new URLSearchParams(window.location.search).get('tab');
            if (tab === 'records') {
                activateProfileTab('profile-records-tab-pane');
            } else if (tab === 'employee') {
                activateProfileTab('profile-employee-tab-pane');
            }
        }

        document.addEventListener('livewire:init', initProfilePictureHandlers);
        document.addEventListener('DOMContentLoaded', function() {
            bindAvatarProfilePictureInput();
            openProfileTabFromQuery();
        });
        document.addEventListener('livewire:navigated', function() {
            setTimeout(function() {
                bindAvatarProfilePictureInput();
                openProfileTabFromQuery();
            }, 100);
        });
    })();
</script>
@endpush
