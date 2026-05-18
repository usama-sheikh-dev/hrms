{{-- Reusable theme fields (ti-form-label + form-control) — same pattern as User Management / Short Course style forms. --}}
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <x-reusable-text-field
        wireModel="data.name"
        label="Department name"
        :required="true"
        errorKey="data.name"
        placeholder="Department name"
        :maxlength="255"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="false"
        errorKey="data.code"
        placeholder="Optional"
        :maxlength="50"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
