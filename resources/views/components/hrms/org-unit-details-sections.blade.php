@props([
    'unit',
])

@php
    /** @var \App\Models\HrmsOrgUnit $unit */
    $levelLabel = \App\Support\HrmsOrganogram::LEVEL_SINGULAR_LABELS[$unit->level] ?? ucfirst((string) $unit->level);
    $statusLabel = $unit->status === 'active' ? __('Active') : __('Inactive');
    $statusClasses = $unit->status === 'active'
        ? 'badge bg-success/10 text-success'
        : 'badge bg-secondary/10 text-secondary';
@endphp

<div class="grid grid-cols-12 gap-5">
    <div class="col-span-12">
        <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
            <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                <h5 class="box-title mb-0 font-semibold">{{ __('Basic Information') }}</h5>
            </div>
            <div class="box-body px-4 py-4 md:px-5">
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Name') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">{{ $unit->name ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Code') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">{{ $unit->code ?: '—' }}</dd>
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

    @if($unit->level !== \App\Support\HrmsOrganogram::LEVEL_HEAD)
        <div class="col-span-12">
            <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('Placement') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                        @if($unit->level === \App\Support\HrmsOrganogram::LEVEL_WING)
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Head') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent)
                                        {{ $unit->parent->name }}@if(filled($unit->parent->code)) ({{ __('Code') }}: {{ $unit->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        @endif

                        @if($unit->level === \App\Support\HrmsOrganogram::LEVEL_SECTION)
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Wing') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent)
                                        {{ $unit->parent->name }}@if(filled($unit->parent->code)) ({{ __('Code') }}: {{ $unit->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Head') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent)
                                        {{ $unit->parent->parent->name }}@if(filled($unit->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        @endif

                        @if($unit->level === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_1)
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Section') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent)
                                        {{ $unit->parent->name }}@if(filled($unit->parent->code)) ({{ __('Code') }}: {{ $unit->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Wing') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent)
                                        {{ $unit->parent->parent->name }}@if(filled($unit->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Head') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent?->parent)
                                        {{ $unit->parent->parent->parent->name }}@if(filled($unit->parent->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        @endif

                        @if($unit->level === \App\Support\HrmsOrganogram::LEVEL_SUB_SECTION_2)
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Section 1 (DD)') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent)
                                        {{ $unit->parent->name }}@if(filled($unit->parent->code)) ({{ __('Code') }}: {{ $unit->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Section') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent)
                                        {{ $unit->parent->parent->name }}@if(filled($unit->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Wing') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent?->parent)
                                        {{ $unit->parent->parent->parent->name }}@if(filled($unit->parent->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold text-slate-500">{{ __('Head') }}</dt>
                                <dd class="mt-1 font-medium text-slate-800 dark:text-white break-words">
                                    @if($unit->parent?->parent?->parent?->parent)
                                        {{ $unit->parent->parent->parent->parent->name }}@if(filled($unit->parent->parent->parent->parent->code)) ({{ __('Code') }}: {{ $unit->parent->parent->parent->parent->code }})@endif
                                    @else
                                        —
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>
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
                <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">{{ __('Staff') }}</dt>
                        <dd class="mt-1 font-medium text-slate-800 dark:text-white">{{ $unit->employeePlacementCount() }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
