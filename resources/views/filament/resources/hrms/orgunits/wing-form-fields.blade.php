@php
    use App\Support\HrmsOrganogram;

    $headName = $headName ?? HrmsOrganogram::headUnitName();
    $codeLocked = true;
@endphp

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-1">Head</label>
        <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
    </div>

    <x-reusable-text-field
        wireModel="data.name"
        label="Wing name"
        :required="true"
        errorKey="data.name"
        placeholder="e.g. Director General (Planning & Development)"
        :maxlength="150"
        modelModifier="blur"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="true"
        errorKey="data.code"
        placeholder="{{ __('Auto-generated on save') }}"
        :maxlength="40"
        :readonly="$codeLocked"
        :htmlRequired="false"
        infoText="{{ __('Assigned automatically as WING-#### on save. You cannot edit this value.') }}"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
