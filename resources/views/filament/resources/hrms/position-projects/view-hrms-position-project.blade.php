@php
    /** @var \App\Models\HrmsProject $project */
@endphp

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

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ $detailsTitle ?? __('Project details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Name')" :value="$project->name" />
                                <x-hrms.detail-field :label="__('Code')" :value="$project->code" />
                                <x-hrms.detail-field :label="__('Status')">
                                    @if($project->status === 'active')
                                        <span class="badge bg-success/10 text-success">{{ __('Active') }}</span>
                                    @else
                                        <span class="badge bg-secondary/10 text-secondary">{{ __('Inactive') }}</span>
                                    @endif
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
