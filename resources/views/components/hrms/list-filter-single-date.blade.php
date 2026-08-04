@props([
    'wireModel' => 'reportDay',
    'label' => 'Date',
    'maxDate' => 'today',
    'placeholder' => 'dd-mm-yyyy',
])

{{-- Match status dropdown width; flatpickr calendar (same as create forms) --}}
<div class="hrms-list-filter-single-date shrink-0 w-[220px] min-w-[200px] max-w-[260px]">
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
