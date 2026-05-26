@php
    use App\Support\HrmsOrganogram;

    $headName = $headName ?? HrmsOrganogram::headUnitName();
    $codeLocked = $codeLocked ?? false;
@endphp

<div class="grid grid-cols-12 gap-x-6 gap-y-4 w-full">
    <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
        <label class="ti-form-label mb-1">Head</label>
        <input type="text" class="form-control bg-slate-50" value="{{ $headName }}" readonly disabled>
        <p class="text-xs text-textmuted mt-1 mb-0">Every wing reports to the HQ head node.</p>
    </div>

    <x-reusable-text-field
        wireModel="data.name"
        label="Wing name"
        :required="true"
        errorKey="data.name"
        placeholder="e.g. Director General (Planning & Development)"
        :maxlength="150"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />

    <x-reusable-text-field
        wireModel="data.code"
        label="Code"
        :required="true"
        errorKey="data.code"
        placeholder="WING-PD"
        :maxlength="40"
        :readonly="$codeLocked"
        colSpan="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12"
    />
</div>
