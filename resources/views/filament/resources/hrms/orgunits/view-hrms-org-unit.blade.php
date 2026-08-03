@php
    /** @var \App\Models\HrmsOrgUnit $unit */
@endphp

{{-- Match registration_sys view pages: Home crumb, Edit/Back, stacked box sections --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-hrms.org-unit-details-sections
                :unit="$unit"
                :ancestor-chain="$ancestorChain ?? []"
                :child-level-label="$childLevelLabel ?? null"
                :child-level-plural-label="$childLevelPluralLabel ?? null"
            />
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
