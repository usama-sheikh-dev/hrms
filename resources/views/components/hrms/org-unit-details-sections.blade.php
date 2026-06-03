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
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Name') }}</dt>
                        <dd class="mt-1">
                            <div class="font-semibold text-slate-900 text-base break-words">{{ $unit->name ?: '—' }}</div>
                            @if(filled($unit->code))
                                <div class="text-sm text-textmuted mt-1">{{ $unit->code }}</div>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Level') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $levelLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Status') }}</dt>
                        <dd class="mt-1">
                            <span class="{{ $statusClasses }}">{{ $statusLabel }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Created At') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $unit->createdAt?->format('M d, Y h:i A') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Updated At') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $unit->updatedAt?->format('M d, Y h:i A') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    @if(count($ancestors) > 0)
        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Organizational hierarchy') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <ol class="space-y-3 mb-0 list-none ps-0">
                        @foreach($ancestors as $ancestor)
                            @php
                                $ancestorLabel = \App\Support\HrmsOrganogram::LEVEL_SINGULAR_LABELS[$ancestor->level] ?? ucfirst((string) $ancestor->level);
                            @endphp
                            <li class="flex flex-wrap items-start gap-x-3 gap-y-1 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500 shrink-0 min-w-[7rem]">{{ $ancestorLabel }}</span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ \App\Support\HrmsOrganogram::viewUrlForUnit($ancestor) }}" class="font-medium text-primary hover:underline break-words">
                                        {{ $ancestor->name }}
                                    </a>
                                    @if(filled($ancestor->code))
                                        <div class="text-xs text-textmuted mt-0.5">{{ $ancestor->code }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                        <li class="flex flex-wrap items-start gap-x-3 gap-y-1 pt-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-primary shrink-0 min-w-[7rem]">{{ $levelLabel }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-slate-900 break-words">{{ $unit->name }}</div>
                                @if(filled($unit->code))
                                    <div class="text-xs text-textmuted mt-0.5">{{ $unit->code }}</div>
                                @endif
                                <div class="text-xs text-primary mt-1">{{ __('Current unit') }}</div>
                            </div>
                        </li>
                    </ol>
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
                                <a href="{{ \App\Support\HrmsOrganogram::viewUrlForUnit($child) }}" class="block min-w-0 text-inherit no-underline hover:text-primary group">
                                    <div class="font-medium text-slate-800 group-hover:text-primary break-words">{{ $child->name }}</div>
                                    @if(filled($child->code))
                                        <div class="text-xs text-textmuted mt-0.5">{{ $child->code }}</div>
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
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Staff') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $unit->employeePlacementCount() }}</dd>
                    </div>
                    @if(filled($childLevelLabel))
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">{{ __('Active :level', ['level' => $childLevelPluralLabel ?? $childLevelLabel]) }}</dt>
                            <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $activeChildren->count() }}</dd>
                        </div>
                    @endif
                </dl>
            </div>
        </div>
    </div>
</div>
