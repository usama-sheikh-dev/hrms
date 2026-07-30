@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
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
    <div @class([
        'hrms-list-filter-dropdown relative shrink-0 z-[1]',
        $compact ? 'w-[10.5rem] min-w-[10rem] max-w-[11rem]' : 'w-[220px] min-w-[200px] max-w-[260px]',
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
            colSpan=""
        />
    </div>
@endif
