@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select option',
    'searchPlaceholder' => 'Search...',
    'subDisplayField' => null,
])

<div class="w-[220px] min-w-[200px] max-w-[260px] relative shrink-0">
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
