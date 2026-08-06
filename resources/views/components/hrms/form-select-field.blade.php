@props([
    'wireModel' => '',
    'label' => '',
    'required' => false,
    'errorKey' => null,
    'colSpan' => 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12',
    'infoText' => null,
    'disabled' => false,
    'options' => [],
    'placeholder' => null,
    /** Default false: only dependent fields (province→district, marital→spouse) should pass true. */
    'reactive' => false,
    'searchPlaceholder' => 'Search...',
    'initialValue' => null,
])

@php
    use App\Support\HrmsSelectOptions;

    $normalizedOptions = HrmsSelectOptions::list($options ?? []);
    $resolvedPlaceholder = filled($placeholder)
        ? (string) $placeholder
        : HrmsSelectOptions::placeholderFor((string) $label);
@endphp

<x-reusable-dropdown
    :wireModel="$wireModel"
    :label="$label"
    :required="$required"
    :errorKey="$errorKey"
    :colSpan="$colSpan"
    :infoText="$infoText"
    :disabled="$disabled"
    :placeholder="$resolvedPlaceholder"
    :searchPlaceholder="$searchPlaceholder"
    :options="$normalizedOptions"
    :reactive="$reactive"
    :initialValue="$initialValue"
/>
