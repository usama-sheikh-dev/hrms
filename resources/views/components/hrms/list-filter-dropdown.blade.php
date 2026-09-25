@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
    /** Kept for BC; institutes-style widths are always used (registration_sys list filters). */
    'compact' => false,
    /** Narrow trigger for short labels (e.g. Status) — panel can still open wider. */
    'narrow' => false,
    'fullWidth' => false,
    'label' => '',
    'disabled' => false,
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
            :disabled="$disabled"
            size="toolbar"
            colSpan=""
        />
    </div>
@else
    <div @class([
        'hrms-list-filter-dropdown relative shrink-0 z-[1]',
        'hrms-list-filter-dropdown--narrow w-[7.5rem] min-w-[7rem] max-w-[8.5rem]' => $narrow,
        'w-[220px] min-w-[200px] max-w-[260px]' => ! $narrow,
    ])>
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
            :disabled="$disabled"
            colSpan=""
        />
    </div>
@endif
