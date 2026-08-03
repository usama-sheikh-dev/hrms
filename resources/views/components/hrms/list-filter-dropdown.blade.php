@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
    /** Kept for BC; institutes-style widths are always used (registration_sys list filters). */
    'compact' => false,
    'fullWidth' => false,
    'label' => '',
])

@if($fullWidth)
    <div class="hrms-list-filter-multiselect hrms-list-filter-select w-full min-w-0 max-w-none">
        <x-reusable-dropdown
            :options="$options"
            valueField="id"
            displayField="name"
            :subDisplayField="$subDisplayField"
            :wireModel="$wireModel"
            :placeholder="$placeholder"
            :searchPlaceholder="$searchPlaceholder"
            :label="$label"
            :reactive="true"
            size="toolbar"
            colSpan=""
        />
    </div>
@else
    {{-- Match registration_sys institutes: w-[220px] min-w-[200px] max-w-[260px] --}}
    <div class="hrms-list-filter-dropdown relative shrink-0 z-[1] w-[220px] min-w-[200px] max-w-[260px]">
        <x-reusable-dropdown
            :options="$options"
            valueField="id"
            displayField="name"
            :subDisplayField="$subDisplayField"
            :wireModel="$wireModel"
            :placeholder="$placeholder"
            :searchPlaceholder="$searchPlaceholder"
            :label="$label"
            :reactive="true"
            colSpan=""
        />
    </div>
@endif
