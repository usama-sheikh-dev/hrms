{{-- HR Training — visit-details style tabs + single table card per category. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1" />

            <x-alert
                type="{{ $this->alertType }}"
                message="{{ $this->alertMessage }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <x-hrms.module-tabs
                :active="$activeTab"
                :tabs="[
                    ['id' => \App\Filament\Pages\HrmsTraining::TAB_PROGRAMS, 'label' => __('Programs'), 'icon' => 'ti ti-book'],
                    ['id' => \App\Filament\Pages\HrmsTraining::TAB_SESSIONS, 'label' => __('Sessions'), 'icon' => 'ti ti-calendar-event'],
                    ['id' => \App\Filament\Pages\HrmsTraining::TAB_ENROLLMENTS, 'label' => __('Enrollments'), 'icon' => 'ti ti-users'],
                ]"
                :ariaLabel="__('Training categories')"
            />

            <div class="grid grid-cols-12 gap-x-6 mt-0">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible" id="hrms-training-box">
                        <div class="box-body py-0 px-0">
                            <div class="relative min-h-[280px]" id="hrms-training-content-block">
                            <x-hrms.list-box-header :title="$panelTitle" layout="toolbar" class="border-b border-slate-100 px-4 md:px-5 mt-0 overflow-visible">
                                <x-hrms.list-filter-toolbar>
                                    <x-slot:fields>
                                        @if($activeTab !== \App\Filament\Pages\HrmsTraining::TAB_PROGRAMS && !empty($programFilterOptions))
                                            <x-hrms.list-filter-dropdown
                                                :options="$programFilterOptions"
                                                wireModel="programFilter"
                                                :placeholder="__('All programs')"
                                                :searchPlaceholder="__('Search programs...')"
                                                :compact="true"
                                            />
                                        @endif
                                        <x-hrms.list-filter-dropdown
                                            :options="$statusFilterOptions"
                                            wireModel="statusFilter"
                                            :placeholder="__('All statuses')"
                                            :searchPlaceholder="__('Search status...')"
                                            :compact="true"
                                        />
                                    </x-slot:fields>
                                    <x-slot:actions>
                                        <x-hrms.list-filter-search :placeholder="$searchPlaceholder" wireModel="tableSearch" :compact="true" />
                                        @if($showFiltersReset ?? false)
                                            <x-hrms.list-filter-reset :show="true" />
                                        @endif
                                        @if($canManage ?? false)
                                            @if($activeTab === \App\Filament\Pages\HrmsTraining::TAB_PROGRAMS)
                                                <button type="button" wire:click="toggleAddProgram" class="ti-btn ti-btn-primary !border-0 btn-wave ti-btn-sm shrink-0 hrms-training-tab-action-btn">
                                                    <i class="ri-add-line me-1"></i>{{ __('Add program') }}
                                                </button>
                                            @elseif($activeTab === \App\Filament\Pages\HrmsTraining::TAB_SESSIONS)
                                                <button type="button" wire:click="toggleAddSession" class="ti-btn ti-btn-primary !border-0 btn-wave ti-btn-sm shrink-0 hrms-training-tab-action-btn">
                                                    <i class="ri-calendar-event-line me-1"></i>{{ __('Schedule session') }}
                                                </button>
                                            @else
                                                <button type="button" wire:click="toggleAssign" class="ti-btn ti-btn-primary !border-0 btn-wave ti-btn-sm shrink-0 hrms-training-tab-action-btn">
                                                    <i class="ri-user-add-line me-1"></i>{{ __('Assign employee') }}
                                                </button>
                                            @endif
                                        @endif
                                    </x-slot:actions>
                                </x-hrms.list-filter-toolbar>
                            </x-hrms.list-box-header>

                            @if(($canManage ?? false) && $activeTab === \App\Filament\Pages\HrmsTraining::TAB_PROGRAMS && $this->showAddProgram)
                                <div class="border-b border-slate-100 px-4 py-4 md:px-5 md:py-5 bg-slate-50/50" wire:key="training-form-program">
                                    <h2 class="text-sm font-semibold text-slate-800 mb-4">{{ __('New training program') }}</h2>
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
                                            <button type="button" wire:click="saveProgram" wire:loading.attr="disabled" class="ti-btn ti-btn-primary !border-0 btn-wave">{{ __('Save program') }}</button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(($canManage ?? false) && $activeTab === \App\Filament\Pages\HrmsTraining::TAB_SESSIONS && $this->showAddSession)
                                <div class="border-b border-slate-100 px-4 py-4 md:px-5 md:py-5 bg-slate-50/50" wire:key="training-form-session">
                                    <h2 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Schedule session') }}</h2>
                                    <div class="grid grid-cols-12 gap-4">
                                        <div class="col-span-12 md:col-span-6">
                                            <label class="ti-form-label">{{ __('Program') }} <span class="text-danger">*</span></label>
                                            <select wire:model="sessionTrainingId" class="ti-form-select w-full">
                                                <option value="">{{ __('Select program') }}</option>
                                                @foreach($allPrograms->where('status', 'active') as $p)
                                                    <option value="{{ $p->id }}">{{ $p->title }}</option>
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
                                            <button type="button" wire:click="saveSession" wire:loading.attr="disabled" class="ti-btn ti-btn-primary !border-0 btn-wave">{{ __('Save session') }}</button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(($canManage ?? false) && $activeTab === \App\Filament\Pages\HrmsTraining::TAB_ENROLLMENTS && $this->showAssign)
                                <div class="border-b border-slate-100 px-4 py-4 md:px-5 md:py-5 bg-slate-50/50" wire:key="training-form-enrollment">
                                    <h2 class="text-sm font-semibold text-slate-800 mb-4">{{ __('Assign employee to program') }}</h2>
                                    <div class="grid grid-cols-12 gap-4">
                                        <div class="col-span-12 md:col-span-6">
                                            <label class="ti-form-label">{{ __('Program') }} <span class="text-danger">*</span></label>
                                            <select wire:model="assignTrainingId" class="ti-form-select w-full">
                                                <option value="">{{ __('Select program') }}</option>
                                                @foreach($allPrograms->where('status', 'active') as $p)
                                                    <option value="{{ $p->id }}">{{ $p->title }}</option>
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
                                            <button type="button" wire:click="assignEmployee" wire:loading.attr="disabled" class="ti-btn ti-btn-primary !border-0 btn-wave">{{ __('Assign') }}</button>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <div
                                class="hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white"
                                id="hrms-training-panel-{{ $activeTab }}"
                                role="tabpanel"
                                aria-labelledby="hrms-training-tab-{{ $activeTab }}"
                                wire:key="training-panel-{{ $activeTab }}"
                            >
                                @if($activeTab === \App\Filament\Pages\HrmsTraining::TAB_PROGRAMS)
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
                                                        <td colspan="6" class="text-center py-8 text-slate-500">{{ __('No programs found.') }}</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                @elseif($activeTab === \App\Filament\Pages\HrmsTraining::TAB_SESSIONS)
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
                                                        <td colspan="{{ ($canManage ?? false) ? 7 : 6 }}" class="text-center py-8 text-slate-500">{{ __('No sessions found.') }}</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                @else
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
                                                        <td colspan="{{ ($canManage ?? false) ? 6 : 5 }}" class="text-center py-8 text-slate-500">{{ __('No enrollments found.') }}</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>
                                @endif
                            </div>

                            <x-hrms.list-tab-loading-overlay
                                wireTarget="setActiveTab"
                                :ariaLabel="__('Loading training list')"
                            />
                            </div>{{-- /hrms-training-content-block --}}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
