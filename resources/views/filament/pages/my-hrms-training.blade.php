{{-- ESS Training — assigned programs and upcoming sessions. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb current="My training" class="mb-4 pt-1">
                <x-slot name="actions">
                    <a href="{{ $hrTrainingUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                        <i class="ri-book-open-line me-1"></i>{{ __('HR training hub') }}
                    </a>
                </x-slot>
            </x-reusable-page-breadcrumb>

            <p class="text-sm text-slate-600 mb-4">
                {{ __('View assigned programs, start training, and see upcoming sessions.') }}
            </p>

            <x-alert
                type="{{ $this->alertType }}"
                message="{{ $this->alertMessage }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-4 mb-6">
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 flex gap-3 items-center">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-primary/10 text-primary"><i class="ri-book-open-line text-lg"></i></span>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500 mb-0">{{ __('Total') }}</p>
                            <p class="text-2xl font-bold text-slate-900 mb-0">{{ $metrics['total'] }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 flex gap-3 items-center">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-amber-500/10 text-amber-700"><i class="ri-mail-send-line text-lg"></i></span>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500 mb-0">{{ __('Assigned') }}</p>
                            <p class="text-2xl font-bold text-slate-900 mb-0">{{ $metrics['assigned'] }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 flex gap-3 items-center">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-sky-500/10 text-sky-700"><i class="ri-play-circle-line text-lg"></i></span>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500 mb-0">{{ __('In progress') }}</p>
                            <p class="text-2xl font-bold text-slate-900 mb-0">{{ $metrics['in_progress'] }}</p>
                        </div>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 flex gap-3 items-center">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-700"><i class="ri-award-line text-lg"></i></span>
                        <div>
                            <p class="text-xs font-semibold uppercase text-slate-500 mb-0">{{ __('Completed') }}</p>
                            <p class="text-2xl font-bold text-slate-900 mb-0">{{ $metrics['completed'] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            @if($upcomingSessions->isNotEmpty())
                <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden mb-6">
                    <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                        <h5 class="box-title mb-0 font-semibold">{{ __('Upcoming sessions') }}</h5>
                    </div>
                    <div class="box-body px-4 py-4 md:px-5">
                        <div class="table-responsive">
                            <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Program') }}</th>
                                        <th>{{ __('Date') }}</th>
                                        <th>{{ __('Time') }}</th>
                                        <th>{{ __('Location') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($upcomingSessions as $s)
                                        <tr wire:key="up-{{ $loop->index }}">
                                            <td>{{ $s['programTitle'] }}</td>
                                            <td>{{ $s['sessionDate'] }}</td>
                                            <td>{{ $s['timeRange'] }}</td>
                                            <td>{{ $s['location'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-hidden">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                    <h5 class="box-title mb-0 font-semibold">{{ __('My enrollments') }}</h5>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <div class="table-responsive">
                        <table class="ti-custom-table ti-striped-table ti-custom-table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Program') }}</th>
                                    <th>{{ __('Duration') }}</th>
                                    <th>{{ __('Assigned') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Completed') }}</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($enrollments as $e)
                                    <tr wire:key="my-enr-{{ $e['id'] }}">
                                        <td class="font-medium">{{ $e['programTitle'] }}</td>
                                        <td>{{ $e['durationHours'] ? $e['durationHours'].' '.__('hr') : '—' }}</td>
                                        <td>{{ $e['assignedAt'] }}</td>
                                        <td>
                                            <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst(str_replace('_', ' ', $e['status'])) }}</span>
                                        </td>
                                        <td>{{ $e['completedAt'] ?? '—' }}</td>
                                        <td class="text-nowrap">
                                            @if($e['canStart'])
                                                <button type="button" wire:click="startProgress({{ $e['id'] }})" class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 btn-wave">{{ __('Start') }}</button>
                                            @endif
                                            @if($e['canDrop'])
                                                <button type="button" wire:click="dropEnrollment({{ $e['id'] }})" class="ti-btn ti-btn-sm ti-btn-danger btn-wave {{ $e['canStart'] ? 'ms-1' : '' }}">{{ __('Drop') }}</button>
                                            @endif
                                            @if(! $e['canStart'] && ! $e['canDrop'])
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center py-6 text-slate-500">{{ __('No training assigned yet. Contact HR to be enrolled in a program.') }}</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
