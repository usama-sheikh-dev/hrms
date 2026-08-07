@props([
    'employee',
    'roleLabel' => null,
    'positionLabel' => null,
    'placementPath' => null,
    'placementSteps' => [],
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-x-6 gap-y-3',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $postings = $employee->relationLoaded('postings')
        ? $employee->postings
        : $employee->postings()->get();
@endphp

@if($postings->isNotEmpty())
    <dl class="{{ $fieldGrid }} mb-3">
        <x-hrms.detail-field :label="__('NAVTTC role')" :value="$roleLabel" />
        <x-hrms.detail-field :label="__('Designation / post')" :value="$positionLabel" />
    </dl>
    @if(filled($placementPath))
        <p class="hrms-hierarchy-path mb-3 break-words">{{ $placementPath }}</p>
    @elseif(count($placementSteps) > 0)
        <ol class="hrms-employee-org-steps list-none ps-0 mb-3">
            @foreach($placementSteps as $step)
                <li class="hrms-employee-org-steps__item">
                    <span class="hrms-employee-org-steps__label">{{ $step['label'] }}</span>
                    <span class="hrms-employee-org-steps__value">{{ $step['name'] }}</span>
                </li>
            @endforeach
        </ol>
    @endif
@endif
<x-hrms.employee-record-history-tables
    :employee="$employee"
    section="posting"
    :always-show="true"
    :show-service-records="false"
/>
