@php
    use App\Support\HrmsOrganogram;

    /** @var \Illuminate\Database\Eloquent\Model $unit */
    $levelSingular = HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? __('Organization');
    $recordLabel = __(':level record', ['level' => $levelSingular]);
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-org-unit-view-page'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.resources.hrms.orgunits.partials.org-unit-record-header', [
                'unit' => $unit,
                'recordLabel' => $recordLabel,
            ])

            <div class="ir-sections">
                <x-hrms.org-unit-details-sections
                    :unit="$unit"
                    :child-level-label="$childLevelLabel ?? null"
                    :child-level-plural-label="$childLevelPluralLabel ?? null"
                />
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')

    {{-- Styles last so a leading <style> cannot steal wire:id from the Livewire root. --}}
    @include('partials.record-detail-styles')
</div>