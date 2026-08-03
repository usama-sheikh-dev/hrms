@props([
    'unit',
    'ancestorChain' => [],
    'childLevelLabel' => null,
    'childLevelPluralLabel' => null,
])

@php
    /** @var \App\Models\HrmsOrgUnit $unit */
    $levelLabel = \App\Support\HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? ucfirst((string) $unit->level);
    $statusLabel = $unit->status === 'active' ? __('Active') : __('Inactive');
    $statusClasses = $unit->status === 'active'
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
    $ancestors = is_array($ancestorChain) ? $ancestorChain : \App\Support\HrmsOrganogram::ancestorChain($unit);
    $hierarchyPath = \App\Support\HrmsOrganogram::hierarchyPathForUnit($unit, $ancestors);
    $activeChildren = $unit->relationLoaded('children')
        ? $unit->children
        : $unit->children()->where('status', 'active')->orderBy('name')->get();
@endphp

{{-- Match registration_sys: stacked box sections with label/p fields --}}
<div class="grid grid-cols-12 gap-x-6">
    <div class="col-span-12">
        <div class="box">
            <div class="box-header">
                <div class="box-title">{{ __('Basic Information') }}</div>
            </div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-hrms.detail-field :label="__('Name')" col-span="2">
                        <span class="break-words">{{ $unit->name ?: '—' }}</span>
                        @if(filled($unit->code))
                            <span class="hrms-detail-value-meta block mt-1">{{ $unit->code }}</span>
                        @endif
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Level')" :value="$levelLabel" />
                    @if(filled($unit->officeScope))
                        <x-hrms.detail-field :label="__('Office type')" :value="\App\Support\HrmsOfficeScope::label($unit->officeScope)" />
                    @endif
                    <x-hrms.detail-field :label="__('Status')">
                        <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Created At')">
                        {{ $unit->createdAt?->format('M d, Y h:i A') ?? '—' }}
                    </x-hrms.detail-field>
                    <x-hrms.detail-field :label="__('Updated At')">
                        {{ $unit->updatedAt?->format('M d, Y h:i A') ?? '—' }}
                    </x-hrms.detail-field>
                </div>
            </div>
        </div>

        @if(filled($hierarchyPath) && count($ancestors) > 0)
            <div class="box mt-4">
                <div class="box-header">
                    <div class="box-title">{{ __('Hierarchy') }}</div>
                </div>
                <div class="box-body">
                    <p class="hrms-hierarchy-path mb-0 mt-1 break-words">{{ $hierarchyPath }}</p>
                </div>
            </div>
        @endif

        @if(filled($childLevelLabel) && $activeChildren->isNotEmpty())
            <div class="box mt-4">
                <div class="box-header">
                    <div class="box-title">{{ __('Child :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel]) }}</div>
                </div>
                <div class="box-body">
                    <ul class="divide-y divide-slate-100 mb-0 ps-0 list-none">
                        @foreach($activeChildren as $child)
                            <li class="py-2.5 first:pt-0 last:pb-0">
                                <a href="{{ \App\Support\HrmsOrganogram::viewUrlForUnit($child) }}" class="hrms-org-child-list__link block min-w-0 text-inherit no-underline hover:text-primary group">
                                    <div class="hrms-org-child-list__name group-hover:text-primary break-words">{{ $child->name }}</div>
                                    @if(filled($child->code))
                                        <div class="hrms-detail-value-meta mt-0.5">{{ $child->code }}</div>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="box mt-4">
            <div class="box-header">
                <div class="box-title">{{ __('Stats') }}</div>
            </div>
            <div class="box-body">
                <div class="grid grid-cols-12 gap-4">
                    <x-hrms.detail-field :label="__('Staff')" :value="(string) $unit->employeePlacementCount()" />
                    @if(filled($childLevelLabel))
                        <x-hrms.detail-field
                            :label="__('Active :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel])"
                            :value="(string) $activeChildren->count()"
                        />
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
