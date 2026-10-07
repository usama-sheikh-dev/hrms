{{-- Isolated posting cascade (Organization-sized Livewire surface). --}}
<div>
    @include('filament.resources.hrms.employees.partials.forms.posting-action-form', [
        'twoCol' => $twoCol,
        'postingScope' => $postingScope,
        'postingDesignations' => $postingDesignations,
        'postingUsesProject' => $postingUsesProject,
        'postingProjectOptions' => $postingProjectOptions,
        'postingAllowsTimeScale' => $postingAllowsTimeScale,
        'officeScopeOptions' => $officeScopeOptions,
    ])
</div>
