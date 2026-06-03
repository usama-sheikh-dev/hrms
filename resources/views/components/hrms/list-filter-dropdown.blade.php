@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
    'compact' => false,
])

<div @class([
    'relative shrink-0',
    $compact ? 'w-[11rem] min-w-[10rem] max-w-[11rem]' : 'w-[220px] min-w-[200px] max-w-[260px]',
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
