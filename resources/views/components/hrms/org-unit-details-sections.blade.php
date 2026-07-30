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
    $fieldGrid = 'hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5';
@endphp

<div class="grid grid-cols-12 gap-5">
    <div class="col-span-12">
        <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
            <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                <h5 class="box-title mb-0 font-semibold">{{ __('Basic Information') }}</h5>
            </div>
            <div class="box-body px-4 py-4 md:px-5">
                <dl class="{{ $fieldGrid }}">
                    <x-hrms.detail-field :label="__('Name')" col-span="2">
                        <div class="break-words">{{ $unit->name ?: '—' }}</div>
                        @if(filled($unit->code))
                            <div class="hrms-detail-value-meta mt-1">{{ $unit->code }}</div>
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
                </dl>
            </div>
        </div>
    </div>

    @if(filled($hierarchyPath) && count($ancestors) > 0)
        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Hierarchy') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <p class="hrms-hierarchy-path mb-0 break-words">{{ $hierarchyPath }}</p>
                </div>
            </div>
        </div>
    @endif

    @if(filled($childLevelLabel) && $activeChildren->isNotEmpty())
        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Child :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel]) }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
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
        </div>
    @endif

    <div class="col-span-12">
        <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
            <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                <h5 class="box-title mb-0 font-semibold">{{ __('Stats') }}</h5>
            </div>
            <div class="box-body px-4 py-4 md:px-5">
                <dl class="{{ $fieldGrid }} mb-0">
                    <x-hrms.detail-field :label="__('Staff')" :value="(string) $unit->employeePlacementCount()" />
                    @if(filled($childLevelLabel))
                        <x-hrms.detail-field
                            :label="__('Active :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel])"
                            :value="(string) $activeChildren->count()"
                        />
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
