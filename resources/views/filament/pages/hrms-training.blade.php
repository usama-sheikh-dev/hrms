{{-- HR Training — programs, sessions, enrollments (developer guide schema). --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    {{-- My training — hidden per current scope. --}}
                    {{--
                    @if(filled($myTrainingUrl ?? null))
                        <a href="{{ $myTrainingUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-user-line me-1"></i>{{ __('My training') }}
                        </a>
                    @endif
                    --}}
                    @if($canManage ?? false)
                        <button type="button" wire:click="toggleAssign" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-user-add-line me-1"></i>{{ __('Assign employee') }}
                        </button>
                        <button type="button" wire:click="toggleAddSession" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-calendar-event-line me-1"></i>{{ __('Schedule session') }}
                        </button>
                        <button type="button" wire:click="toggleAddProgram" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-add-line me-1"></i>{{ __('Add program') }}
                        </button>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <p class="text-sm text-slate-600 mb-4">
                {{ __('Programs, scheduled sessions, and employee enrollments.') }}
            </p>

            <x-alert
                type="{{ $this->alertType }}"
                message="{{ $this->alertMessage }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-4 mb-6">
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Active programs') }}</p>
                        <p class="text-2xl font-bold text-slate-900 mb-0">{{ $activePrograms }}</p>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Programs') }}</p>
                        <p class="text-2xl font-bold text-slate-900 mb-0">{{ $programs->count() }}</p>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Enrollments') }}</p>
                        <p class="text-2xl font-bold text-slate-900 mb-0">{{ $enrollments->count() }}</p>
                    </div>
                </div>
            </div>

            @if(($canManage ?? false) && $this->showAddProgram)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('New training program') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" wire:model="newTitle" class="form-control w-full" maxlength="200" />
                            @error('newTitle') <p class="text-danger text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Lead trainer') }}</label>
                            <select wire:model="newTrainerId" class="ti-form-select w-full">
                                <option value="">{{ __('— None —') }}</option>
                                @foreach($employeeOptions as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->employeeCode }} — {{ $emp->firstName }} {{ $emp->lastName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12">
                            <label class="ti-form-label">{{ __('Description') }}</label>
                            <textarea wire:model="newDescription" class="form-control w-full" rows="3"></textarea>
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Duration (hours)') }}</label>
                            <input type="number" min="1" wire:model="newDurationHours" class="form-control w-full" />
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAddProgram" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveProgram" wire:loading.attr="disabled" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Save program') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            @if(($canManage ?? false) && $this->showAddSession)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('Schedule session') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Program') }} <span class="text-danger">*</span></label>
                            <select wire:model="sessionTrainingId" class="ti-form-select w-full">
                                <option value="">{{ __('Select program') }}</option>
                                @foreach($programs->where('status', 'active') as $p)
                                    <option value="{{ $p['id'] }}">{{ $p['title'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Date') }} <span class="text-danger">*</span></label>
                            <input type="date" wire:model="sessionDate" class="form-control w-full" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Location / link') }}</label>
                            <input type="text" wire:model="sessionLocation" class="form-control w-full" placeholder="{{ __('Room or meeting URL') }}" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Start') }} <span class="text-danger">*</span></label>
                            <input type="time" wire:model="startTime" class="form-control w-full" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('End') }} <span class="text-danger">*</span></label>
                            <input type="time" wire:model="endTime" class="form-control w-full" />
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Session trainer') }}</label>
                            <select wire:model="sessionTrainerId" class="ti-form-select w-full">
                                <option value="">{{ __('— Program default —') }}</option>
                                @foreach($employeeOptions as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->employeeCode }} — {{ $emp->firstName }} {{ $emp->lastName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAddSession" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveSession" wire:loading.attr="disabled" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Save session') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            @if(($canManage ?? false) && $this->showAssign)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('Assign employee to program') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Program') }} <span class="text-danger">*</span></label>
                            <select wire:model="assignTrainingId" class="ti-form-select w-full">
                                <option value="">{{ __('Select program') }}</option>
                                @foreach($programs->where('status', 'active') as $p)
                                    <option value="{{ $p['id'] }}">{{ $p['title'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Employee') }} <span class="text-danger">*</span></label>
                            <select wire:model="assignEmployeeId" class="ti-form-select w-full">
                                <option value="">{{ __('Select employee') }}</option>
                                @foreach($employeeOptions as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->employeeCode }} — {{ $emp->firstName }} {{ $emp->lastName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAssign" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="assignEmployee" wire:loading.attr="disabled" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Assign') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Training programs') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Program') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Duration') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Trainer') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Enrolled') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Sessions') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($programs as $p)
                                            <tr wire:key="prog-{{ $p['id'] }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-start font-medium text-slate-800">
                                                    {{ $p['title'] }}
                                                    @if(filled($p['description']))
                                                        <p class="text-xs text-slate-500 font-normal mb-0 mt-1">{{ \Illuminate\Support\Str::limit($p['description'], 80) }}</p>
                                                    @endif
                                                </td>
                                                <td class="text-start text-sm text-slate-600">{{ $p['durationHours'] ? $p['durationHours'].' '.__('hr') : '—' }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $p['trainerName'] }}</td>
                                                <td class="text-start">{{ $p['enrollments_count'] }}</td>
                                                <td class="text-start">{{ $p['sessions_count'] }}</td>
                                                <td class="text-start">
                                                    <span class="badge {{ $p['status'] === 'active' ? 'bg-primary/10 text-primary' : 'bg-slate-200 text-slate-700' }} rounded px-2 py-0.5 text-xs">{{ ucfirst($p['status']) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="text-center py-8 text-slate-500">{{ __('No programs yet. Add a program or run the training seeder.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Scheduled sessions') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Program') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Date') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Time') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Location') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Trainer') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                            @if($canManage ?? false)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($sessions as $s)
                                            <tr wire:key="sess-{{ $s['id'] }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-start font-medium text-slate-800">{{ $s['programTitle'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $s['sessionDate'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $s['timeRange'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $s['location'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $s['trainerName'] }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst(str_replace('_', ' ', $s['status'])) }}</span>
                                                </td>
                                                @if($canManage ?? false)
                                                    <td class="text-start text-nowrap">
                                                        @if($s['status'] === 'scheduled')
                                                            <button type="button" wire:click="setSessionStatus({{ $s['id'] }}, 'completed')" class="ti-btn ti-btn-sm ti-btn-success btn-wave">{{ __('Complete') }}</button>
                                                            <button type="button" wire:click="setSessionStatus({{ $s['id'] }}, 'cancelled')" class="ti-btn ti-btn-sm ti-btn-danger btn-wave ms-1">{{ __('Cancel') }}</button>
                                                        @else
                                                            <span class="text-textmuted text-sm">—</span>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ ($canManage ?? false) ? 7 : 6 }}" class="text-center py-8 text-slate-500">{{ __('No sessions scheduled.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Enrollments') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[120px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Employee') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Program') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Assigned') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Status') }}</th>
                                            <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Completed') }}</th>
                                            @if($canManage ?? false)
                                                <th class="text-start text-defaulttextcolor dark:text-defaulttextcolor/80">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($enrollments as $e)
                                            <tr wire:key="enr-{{ $e['id'] }}" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                                <td class="text-start font-medium text-slate-800">{{ $e['employeeName'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $e['programTitle'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $e['assignedAt'] }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst(str_replace('_', ' ', $e['status'])) }}</span>
                                                </td>
                                                <td class="text-start text-sm text-slate-600">{{ $e['completedAt'] ?? '—' }}</td>
                                                @if($canManage ?? false)
                                                    <td class="text-start text-nowrap">
                                                        @if($e['status'] === 'assigned')
                                                            <button type="button" wire:click="setEnrollmentStatus({{ $e['id'] }}, 'in_progress')" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave">{{ __('In progress') }}</button>
                                                        @endif
                                                        @if(in_array($e['status'], ['assigned', 'in_progress']))
                                                            <button type="button" wire:click="setEnrollmentStatus({{ $e['id'] }}, 'completed')" class="ti-btn ti-btn-sm ti-btn-success btn-wave {{ $e['status'] === 'assigned' ? 'ms-1' : '' }}">{{ __('Complete') }}</button>
                                                        @endif
                                                        @if($e['status'] !== 'dropped' && $e['status'] !== 'completed')
                                                            <button type="button" wire:click="setEnrollmentStatus({{ $e['id'] }}, 'dropped')" class="ti-btn ti-btn-sm ti-btn-danger btn-wave ms-1">{{ __('Drop') }}</button>
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ ($canManage ?? false) ? 6 : 5 }}" class="text-center py-8 text-slate-500">{{ __('No enrollments yet.') }}</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
