<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(\App\Support\Hrms::can(auth()->user(), 'HRMS_RECRUITMENT', 'create') && filled($scheduleInterviewUrl ?? null))
                        <a href="{{ $scheduleInterviewUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-calendar-event-line me-1"></i>Schedule interview
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert type="{{ $this->alertType }}" message="{{ $this->alertMessage }}" :dismissible="true" :autoDismiss="true" />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                            <div class="flex items-center gap-2 shrink-0">
                                <label class="text-sm text-slate-600 me-1" for="pipeline-job-select">Job</label>
                                <select id="pipeline-job-select" wire:model.live="job" class="ti-form-select text-sm min-w-[14rem]">
                                    <option value="">— Select job —</option>
                                    @foreach(($jobs ?? collect()) as $j)
                                        <option value="{{ $j->id }}">{{ $j->title }} ({{ $j->status }})</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            @if($currentJob)
                                <p class="text-sm text-slate-600 mb-4">
                                    <span class="font-medium text-slate-800">{{ $currentJob->title }}</span>
                                    @if($currentJob->department)
                                        <span class="mx-1">·</span>{{ $currentJob->department->name }}
                                    @endif
                                </p>
                            @endif

                            @if(!$job)
                                <p class="text-slate-500 py-6 text-center">Select a job to view the candidate pipeline.</p>
                            @else
                                <div class="flex gap-3 overflow-x-auto pb-2 snap-x">
                                    @foreach(($stages ?? []) as $stage)
                                        @php
                                            $label = ucfirst(str_replace('_', ' ', $stage));
                                            $apps = $columns[$stage] ?? [];
                                        @endphp
                                        <div class="snap-start min-w-[260px] max-w-[280px] shrink-0 border border-slate-200 rounded-xl bg-slate-50/80 flex flex-col max-h-[70vh]">
                                            <div class="px-3 py-2 border-b border-slate-200 bg-white rounded-t-xl font-semibold text-sm text-slate-800 flex justify-between items-center">
                                                <span>{{ $label }}</span>
                                                <span class="text-xs font-normal text-slate-500">{{ count($apps) }}</span>
                                            </div>
                                            <div class="p-2 space-y-2 overflow-y-auto flex-1">
                                                @forelse($apps as $app)
                                                    <div wire:key="pl-app-{{ $app->id }}" class="rounded-lg border border-slate-200 bg-white p-3 shadow-sm">
                                                        <div class="font-medium text-slate-900">{{ $app->candidate?->name ?? 'Candidate #'.$app->candidateId }}</div>
                                                        @if($app->candidate?->email)
                                                            <div class="text-xs text-slate-500 truncate">{{ $app->candidate->email }}</div>
                                                        @endif
                                                        <div class="text-xs text-slate-400 mt-1">Applied {{ $app->appliedAt?->format('M j, Y') }}</div>
                                                        @if($stage === 'selected' && ($canConvertToEmployee ?? false))
                                                            <div class="mt-2 pt-2 border-t border-slate-100 space-y-2">
                                                                @if($app->convertedEmployeeId)
                                                                    <a href="{{ \App\Filament\Resources\HrmsEmployees\HrmsEmployeeResource::getUrl('edit', ['record' => $app->convertedEmployeeId]) }}" class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 w-full justify-center btn-wave shadow-sm">
                                                                        <i class="ri-user-line me-1"></i>View employee
                                                                    </a>
                                                                @else
                                                                    <a href="{{ \App\Filament\Pages\HrmsConvertApplicationToEmployee::getUrl().'?application='.$app->id }}" class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 w-full justify-center btn-wave shadow-sm">
                                                                        <i class="ri-user-add-line me-1"></i>Convert to employee
                                                                    </a>
                                                                @endif
                                                            </div>
                                                        @endif
                                                        @if(($canMove ?? false) && !$app->convertedEmployeeId)
                                                            <div class="mt-2 pt-2 border-t border-slate-100">
                                                                <span class="text-xs text-slate-500 block mb-1">Move to</span>
                                                                <div class="flex flex-wrap gap-1">
                                                                    @foreach(($stages ?? []) as $st)
                                                                        <button
                                                                            type="button"
                                                                            wire:click="moveToStage({{ (int) $app->id }}, @js($st))"
                                                                            @class([
                                                                                'text-xs px-2 py-1 rounded border transition font-semibold',
                                                                                'hrms-ref-btn-primary !border-0 shadow-sm' => $app->stage === $st,
                                                                                'bg-white text-slate-700 border-slate-200 hover:border-[#4b62be]/50 hover:text-[#2f4798]' => $app->stage !== $st,
                                                                            ])
                                                                        >{{ str_replace('_', ' ', $st) }}</button>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @empty
                                                    <p class="text-xs text-slate-400 px-1 py-4 text-center">No candidates</p>
                                                @endforelse
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
