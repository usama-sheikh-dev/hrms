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

<div class="grid grid-cols-12 gap-5">
    <div class="col-span-12">
        <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
            <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                <h5 class="box-title mb-0 font-semibold">{{ __('Basic Information') }}</h5>
            </div>
            <div class="box-body px-4 py-4 md:px-5">
                <dl class="hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5">
                    <div class="md:col-span-2">
                        <dt>{{ __('Name') }}</dt>
                        <dd class="mt-1">
                            <div class="break-words">{{ $unit->name ?: '—' }}</div>
                            @if(filled($unit->code))
                                <div class="hrms-detail-value-meta mt-1">{{ $unit->code }}</div>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('Level') }}</dt>
                        <dd class="mt-1">{{ $levelLabel }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Status') }}</dt>
                        <dd class="mt-1">
                            <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt>{{ __('Created At') }}</dt>
                        <dd class="mt-1">{{ $unit->createdAt?->format('M d, Y h:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt>{{ __('Updated At') }}</dt>
                        <dd class="mt-1">{{ $unit->updatedAt?->format('M d, Y h:i A') ?? '—' }}</dd>
                    </div>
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
                    <p class="hrms-hierarchy-path text-sm font-medium text-slate-800 mb-0 break-words">{{ $hierarchyPath }}</p>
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
                <dl class="hrms-detail-dl grid grid-cols-1 sm:grid-cols-2 gap-x-10 gap-y-5 mb-0">
                    <div>
                        <dt>{{ __('Staff') }}</dt>
                        <dd class="mt-1">{{ $unit->employeePlacementCount() }}</dd>
                    </div>
                    @if(filled($childLevelLabel))
                        <div>
                            <dt>{{ __('Active :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel]) }}</dt>
                            <dd class="mt-1">{{ $activeChildren->count() }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
