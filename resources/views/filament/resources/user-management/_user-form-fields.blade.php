{{-- Hide browser's native password reveal so only our toggle shows (avoids double eyes in Chrome/Edge) --}}
@push('styles')
<style>
    .user-mgmt-password-field input::-ms-reveal { display: none !important; }
    .user-mgmt-password-field input::-ms-clear { display: none !important; }
</style>
@endpush

{{-- Shared form fields for both create and edit --}}
{{-- Hidden role field to ensure it's always submitted --}}
<input type="hidden" name="data.role" x-model="data.role" />
<input type="hidden" name="selectedRole" x-model="selectedRole" />

{{-- Basic Information Box --}}
<div class="box">
    <div class="box-header">
        <div class="box-title">Basic Information</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
            {{-- Full Name --}}
            <x-reusable-text-field
                label="Full Name"
                :required="true"
                placeholder="Enter full name"
                colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                name="data.name"
                x-model="data.name"
                x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['name'] }"
            >
                <template x-if="errors['name']">
                    <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['name']"></span>
                </template>
            </x-reusable-text-field>

            {{-- Username --}}
            <x-reusable-text-field
                label="Username"
                :required="true"
                placeholder="Enter username"
                colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                name="data.username"
                autocomplete="off"
                autocapitalize="none"
                spellcheck="false"
                x-model="data.username"
                x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['username'] }"
            >
                <template x-if="errors['username']">
                    <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['username']"></span>
                </template>
            </x-reusable-text-field>

            {{-- Email --}}
            <x-reusable-text-field
                label="Email"
                type="email"
                :required="true"
                placeholder="Enter email address"
                colSpan="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12"
                name="data.email"
                x-model="data.email"
                x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['email'] }"
            >
                <template x-if="errors['email']">
                    <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['email']"></span>
                </template>
            </x-reusable-text-field>

            {{-- Password (with show/hide toggle - single icon, browser native reveal hidden to avoid double eyes) --}}
            <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12 user-mgmt-password-field">
                <label for="data.password" class="ti-form-label">
                    Password
                    @if($isCreate)
                        <span class="text-danger">*</span>
                    @endif
                </label>
                <div class="relative" x-data="{ showPassword: false }">
                    <input
                        id="data.password"
                        :type="showPassword ? 'text' : 'password'"
                        name="data.password"
                        x-model="data.password"
                        autocomplete="new-password"
                        placeholder="{{ $isCreate ? 'Enter password' : 'Leave blank to keep current password' }}"
                        class="form-control pr-10 user-mgmt-password-input"
                        style="padding: 0.6rem 0.75rem !important;"
                        x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['password'] }"
                        @if($isCreate) required @endif
                    >
                    <button
                        type="button"
                        tabindex="-1"
                        aria-label="Toggle password visibility"
                        @click="showPassword = !showPassword"
                        class="absolute right-0 top-0 bottom-0 w-10 flex items-center justify-center bg-white dark:bg-bodybg text-textmuted dark:text-textmuted/50 hover:text-defaulttextcolor focus:outline-none border-0 rounded-r cursor-pointer"
                    >
                        <i class="text-lg align-middle pointer-events-none" :class="showPassword ? 'ri-eye-off-line' : 'ri-eye-line'"></i>
                    </button>
                </div>
                <template x-if="errors['password']">
                    <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['password']"></span>
                </template>
            </div>

            {{-- Role --}}
            <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12">
                <label for="role" class="ti-form-label">Role <span class="text-danger">*</span></label>
                @php
                    $roles = [
                        ['id' => 'convener', 'name' => 'Convener'],
                        ['id' => 'assessor', 'name' => 'Assessor'],
                        ['id' => 'committee', 'name' => 'Committee'],
                    ];
                @endphp
                <x-reusable-dropdown
                    :options="$roles"
                    valueField="id"
                    displayField="name"
                    alpineModel="selectedRole"
                    alpineName="'selectedRole'"
                    placeholder="Select Role"
                    searchPlaceholder="Search role..."
                    :required="true"
                >
                    <template x-if="errors['role']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['role']"></span>
                    </template>
                </x-reusable-dropdown>
            </div>
        </div>
    </div>
</div>

{{-- Convener Information Box (shown when role is convener) --}}
<template x-if="selectedRole === 'convener'">
    <div class="box">
        <div class="box-header">
            <div class="box-title">Convener Information</div>
        </div>
        <div class="box-body">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                {{-- Mobile --}}
                <x-reusable-contact-number
                    label="Mobile"
                    type="mobile"
                    :required="true"
                    colSpan="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12"
                    name="data.mobile"
                    alpineName="'data.mobile'"
                    x-model="data.mobile"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['mobile'] }"
                >
                    <template x-if="errors['mobile']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['mobile']"></span>
                    </template>
                </x-reusable-contact-number>

                {{-- Wing/Section --}}
                <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12">
                    <label for="wing_id" class="ti-form-label">Wing/Section <span class="text-danger">*</span></label>
                    <x-reusable-dropdown
                        :options="$this->getWings()"
                        valueField="id"
                        displayField="name"
                        alpineModel="data.wing_id"
                        alpineName="'data.wing_id'"
                        placeholder="Select Wing/Section"
                        searchPlaceholder="Search wing..."
                        :required="true"
                    >
                        <template x-if="errors['wing_id']">
                            <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['wing_id']"></span>
                        </template>
                    </x-reusable-dropdown>
                </div>

                {{-- Designation --}}
                <div class="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12">
                    <label for="designation_id" class="ti-form-label">Designation <span class="text-danger">*</span></label>
                    <x-reusable-dropdown
                        :options="$this->getDesignations()"
                        valueField="id"
                        displayField="name"
                        alpineModel="data.designation_id"
                        alpineName="'data.designation_id'"
                        placeholder="Select Designation"
                        searchPlaceholder="Search designation..."
                        :required="true"
                    >
                        <template x-if="errors['designation_id']">
                            <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['designation_id']"></span>
                        </template>
                    </x-reusable-dropdown>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- Assessor Information Box (shown when role is assessor) --}}
<template x-if="selectedRole === 'assessor'">
    <div class="box">
        <div class="box-header">
            <div class="box-title">Assessor Information</div>
        </div>
        <div class="box-body">
            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3">
                {{-- Mobile --}}
                <x-reusable-contact-number
                    label="Mobile"
                    type="mobile"
                    :required="true"
                    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                    name="data.assessor_mobile"
                    alpineName="'data.assessor_mobile'"
                    x-model="data.assessor_mobile"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['assessor_mobile'] }"
                >
                    <template x-if="errors['assessor_mobile']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['assessor_mobile']"></span>
                    </template>
                </x-reusable-contact-number>

                {{-- CNIC --}}
                <x-reusable-cnic-field
                    label="CNIC"
                    :required="true"
                    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                    name="data.cnic"
                    alpineName="'data.cnic'"
                    x-model="data.cnic"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['cnic'] }"
                >
                    <template x-if="errors['cnic']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['cnic']"></span>
                    </template>
                </x-reusable-cnic-field>

                {{-- Permanent Address --}}
                <div class="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12">
                    <label for="permanent_address" class="ti-form-label">Permanent Address <span class="text-danger">*</span></label>
                    <textarea 
                        id="permanent_address"
                        name="data.permanent_address"
                        x-model="data.permanent_address"
                        class="form-control" 
                        x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['permanent_address'] }"
                        style="padding: 0.6rem 0.75rem !important;"
                        placeholder="Enter permanent address"
                        rows="3"
                        required></textarea>
                    <template x-if="errors['permanent_address']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['permanent_address']"></span>
                    </template>
                </div>

                {{-- Bank Name --}}
                <x-reusable-text-field
                    label="Bank Name"
                    :required="true"
                    placeholder="Enter bank name (no numbers)"
                    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                    name="data.bank_name"
                    x-model="data.bank_name"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['bank_name'] }"
                >
                    <template x-if="errors['bank_name']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['bank_name']"></span>
                    </template>
                </x-reusable-text-field>

                {{-- Account Number --}}
                <x-reusable-text-field
                    label="Account Number"
                    :required="true"
                    placeholder="Enter account number (numbers only)"
                    colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
                    name="data.account_no"
                    x-model="data.account_no"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['account_no'] }"
                >
                    <template x-if="errors['account_no']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['account_no']"></span>
                    </template>
                </x-reusable-text-field>

                {{-- Account Title --}}
                <x-reusable-text-field
                    label="Account Title"
                    :required="true"
                    placeholder="Enter account title (no numbers)"
                    colSpan="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12"
                    name="data.account_title"
                    x-model="data.account_title"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['account_title'] }"
                >
                    <template x-if="errors['account_title']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['account_title']"></span>
                    </template>
                </x-reusable-text-field>

                {{-- Qualification --}}
                <x-reusable-text-field
                    label="Qualification"
                    :required="true"
                    placeholder="Enter qualification"
                    colSpan="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12"
                    name="data.qualification"
                    x-model="data.qualification"
                    x-bind:class="{ 'border-danger ring-2 ring-red-500': !!errors['qualification'] }"
                >
                    <template x-if="errors['qualification']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['qualification']"></span>
                    </template>
                </x-reusable-text-field>

                {{-- Date of Birth --}}
                <x-reusable-date-picker
                    alpineModel="data.date_of_birth"
                    alpineName="'data.date_of_birth'"
                    label="Date of Birth"
                    :required="true"
                    placeholder="dd-mm-yyyy"
                    maxDate="today"
                    colSpan="xl:col-span-4 lg:col-span-4 md:col-span-4 sm:col-span-12 col-span-12"
                >
                    <template x-if="errors['date_of_birth']">
                        <span class="text-danger text-sm mt-1 block font-medium" x-text="errors['date_of_birth']"></span>
                    </template>
                </x-reusable-date-picker>
            </div>
        </div>
    </div>
</template>

{{-- Form Actions --}}
<div class="flex justify-end gap-3 mt-6">
    <a href="{{ \App\Filament\Resources\UserManagement\UserManagementResource::getUrl('index') }}" 
       class="ti-btn bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 btn-wave">
        <i class="ri-close-line me-1"></i>Cancel
    </a>
    <button
        type="submit"
        class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center"
        wire:loading.attr="disabled"
        wire:target="{{ $isCreate ? 'create' : 'save' }}"
    >
        <span wire:loading.remove wire:target="{{ $isCreate ? 'create' : 'save' }}" class="inline-flex items-center">
            <i class="ri-save-line me-1"></i>{{ $isCreate ? 'Create' : 'Save' }}
        </span>
        <span wire:loading wire:target="{{ $isCreate ? 'create' : 'save' }}" class="inline-flex items-center">
            <i class="ri-loader-2-fill text-[1rem] animate-spin me-2"></i>{{ $isCreate ? 'Creating...' : 'Saving...' }}
        </span>
    </button>
</div>
