<div class="hrms-profile-photo-field w-full col-span-full">
    <x-reusable-file-upload
        wireModel="data.profilePhoto"
        :label="__('Profile photo')"
        accept="image/jpeg,image/jpg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
        maxSize="2MB"
        colSpan=""
        :helpText="__('JPG, PNG, or WEBP — maximum 2 MB.')"
    />
</div>
