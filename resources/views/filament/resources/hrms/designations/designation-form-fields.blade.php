@php
    use App\Models\HrmsDepartment;

    $designationDepartmentOptions = HrmsDepartment::query()
        ->where('status', 'active')
        ->orderBy('name')
        ->get(['id', 'name'])
        ->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])
        ->values()
        ->all();
@endphp
<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <x-reusable-text-field
        wireModel="data.name"
        label="Designation name"
        :required="true"
        errorKey="data.name"
        placeholder="Designation name"
        :maxlength="255"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <x-reusable-dropdown
        wireModel="data.departmentId"
        label="Department"
        :required="true"
        errorKey="data.departmentId"
        placeholder="Select department"
        :options="$designationDepartmentOptions"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
    <x-reusable-text-field
        wireModel="data.level"
        label="Level"
        :required="false"
        errorKey="data.level"
        placeholder="Optional"
        :maxlength="50"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
