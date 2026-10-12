<div class="hrms-profile-photo-field w-full">
    <div class="hrms-file-upload-field w-full">
        <x-reusable-file-picker
            wireModel="data.profilePhoto"
            :enableWireModel="true"
            :label="__('Profile Photo')"
            accept=".jpg,.jpeg,.png"
            :maxSizeBytes="2097152"
            errorKey="data.profilePhoto"
            colSpan=""
            :helpText="__('Accepted formats: JPG, JPEG, PNG (Max: 2MB)')"
        />
    </div>
</div>
