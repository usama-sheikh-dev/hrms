@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
    'compact' => false,
])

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
        :reactive="true"
        colSpan=""
    />
</div>
