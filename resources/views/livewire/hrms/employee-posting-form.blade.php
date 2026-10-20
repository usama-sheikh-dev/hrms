{{-- Isolated posting cascade (Organization-sized Livewire surface). --}}
<div>
    @include('filament.resources.hrms.employees.partials.forms.posting-action-form', [
        'twoCol' => $twoCol,
        'postingScope' => $postingScope,
        'postingDesignations' => $postingDesignations,
        'postingUsesProject' => $postingUsesProject,
        'postingProjectOptions' => $postingProjectOptions,
        'postingAllowsOps' => $postingAllowsOps,
        'postingOpsPayScaleLabel' => $postingOpsPayScaleLabel,
        'postingOpsDesignationOptions' => $postingOpsDesignationOptions,
        'officeScopeOptions' => $officeScopeOptions,
    ])
</div>
