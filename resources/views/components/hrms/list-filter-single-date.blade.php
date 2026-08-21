@props([
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => 'today',
    'placeholder' => 'dd-mm-yyyy',
])

{{-- Default width matches other list filters; attendance stacked filters override to w-full --}}
<div {{ $attributes->class(['hrms-list-filter-single-date shrink-0 w-[220px] min-w-[200px] max-w-[260px]']) }}>
    <label class="sr-only" for="hrms-single-date-{{ str_replace('.', '-', $wireModel) }}">{{ $label }}</label>
    <x-reusable-date-picker
        :id="'hrms-single-date-'.str_replace('.', '-', $wireModel)"
        :wireModel="$wireModel"
        label=""
        :placeholder="$placeholder"
        :maxDate="$maxDate"
        :required="false"
        :wireLive="true"
        colSpan="w-full"
    />
</div>
