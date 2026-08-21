@props([
    'employee',
    'roleLabel' => null,
    'positionLabel' => null,
    'placementPath' => null,
    'placementSteps' => [],
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
])

<x-hrms.employee-record-history-tables
    :employee="$employee"
    section="posting"
    :always-show="true"
    :show-service-records="false"
    :role-label="$roleLabel"
/>
