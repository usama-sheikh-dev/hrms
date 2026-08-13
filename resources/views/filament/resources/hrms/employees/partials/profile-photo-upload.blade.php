<div class="hrms-profile-photo-field w-full">
    <x-reusable-file-upload
        wireModel="data.profilePhoto"
        :label="__('Profile Photo')"
        accept="image/jpeg,image/jpg,image/png,.jpg,.jpeg,.png"
        maxSize="2MB"
        colSpan=""
        :hidePath="true"
    />
</div>
