@props([
    'options' => [],
    'wireModel' => '',
    'placeholder' => 'Select options',
    'searchPlaceholder' => 'Search...',
    'label' => '',
    'compact' => true,
    'fullWidth' => false,
    'defer' => false,
    'summarySingular' => '',
    'summaryPlural' => '',
])

<div @class([
    'hrms-list-filter-multiselect',
    $fullWidth ? 'w-full min-w-0 max-w-none' : 'shrink-0 '.($compact ? 'min-w-[11rem] max-w-[14rem]' : 'min-w-[14rem] max-w-[18rem]'),
])>
    <x-reusable-multiselect-dropdown
        :options="$options"
        valueField="id"
        displayField="name"
        :wireModel="$wireModel"
        :placeholder="$placeholder"
        :searchPlaceholder="$searchPlaceholder"
        :label="$label"
        :defer="$defer"
        :summaryTrigger="true"
        :summarySingular="$summarySingular"
        :summaryPlural="$summaryPlural"
        helperText=""
        colSpan=""
    />
</div>
