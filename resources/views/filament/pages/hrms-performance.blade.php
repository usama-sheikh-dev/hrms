{{-- Performance management — hierarchy-wise goals, reviews, feedback. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if(($canManageTeam ?? false) && $selectedEmployeeId)
                        <button type="button" wire:click="toggleAddFeedback" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-chat-3-line me-1"></i>{{ __('Give feedback') }}
                        </button>
                        <button type="button" wire:click="toggleAddReview" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-file-list-3-line me-1"></i>{{ __('New review') }}
                        </button>
                        <button type="button" wire:click="toggleAddGoal" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-add-line me-1"></i>{{ __('Add goal') }}
                        </button>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert
                type="{{ $this->alertType }}"
                message="{{ $this->alertMessage }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-4 mb-6">
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Active goals') }}</p>
                        <p class="text-2xl font-bold text-slate-900 mb-0">{{ $activeGoals }}</p>
                    </div>
                </div>
            </div>

            @if(($canManageTeam ?? false) && ($hasHqWideAccess ?? false))
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-sm font-semibold text-slate-800 mb-3">{{ __('Filters') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-4">
                            <label class="ti-form-label">{{ __('Wing') }}</label>
                            <select wire:model.live="wingFilter" class="ti-form-select w-full">
                                <option value="">{{ __('All wings') }}</option>
                                @foreach($wingOptions as $wing)
                                    <option value="{{ $wing->id }}">{{ $wing->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="ti-form-label">{{ __('Section') }}</label>
                            <select wire:model.live="sectionFilter" class="ti-form-select w-full" @disabled(! $wingFilter)>
                                <option value="">{{ __('All sections') }}</option>
                                @foreach($sectionOptions as $section)
                                    <option value="{{ $section->id }}">{{ $section->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-span-12 md:col-span-4">
                            <label class="ti-form-label">{{ __('Role') }}</label>
                            <select wire:model.live="roleLevelFilter" class="ti-form-select w-full">
                                <option value="">{{ __('All roles') }}</option>
                                @foreach($roleFilterOptions as $code => $label)
                                    <option value="{{ $code }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
            @endif

            @if(($employeeOptions ?? collect())->isNotEmpty())
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <label class="ti-form-label">{{ __('Employee') }} ({{ $employeeOptions->count() }})</label>
                    <select wire:model.live="employeeFilter" class="ti-form-select w-full max-w-xl">
                        @foreach($employeeOptions as $emp)
                            @php
                                $placement = collect([
                                    $emp->orgWing?->name,
                                    $emp->orgSection?->name,
                                    $emp->orgSubSection1?->name,
                                    $emp->orgSubSection2?->name,
                                ])->filter()->implode(' / ');
                                $roleLabel = \App\Support\HrmsNavttcRoleLevels::label($emp->roleLevelCode);
                            @endphp
                            <option value="{{ $emp->id }}">
                                {{ $emp->employeeCode }} — {{ $emp->firstName }} {{ $emp->lastName }}
                                @if($roleLabel !== 'Role') [{{ $roleLabel }}] @endif
                                @if($placement !== '') ({{ $placement }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>
            @elseif($canManageTeam ?? false)
                <div class="box hrms-ref-panel border border-amber-200 rounded-xl p-4 mb-6 text-amber-900 bg-amber-50">
                    <p class="mb-0 text-sm">{{ __('No employees match the current filters. Confirm staff have role level and wing/section placement on their employee record.') }}</p>
                </div>
            @endif

            @if(($canManageTeam ?? false) && $this->showAddGoal && $selectedEmployeeId)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('New goal') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-6">
                            <label class="ti-form-label">{{ __('Title') }} <span class="text-danger">*</span></label>
                            <input type="text" wire:model="goalTitle" class="form-control w-full" maxlength="200" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Target') }}</label>
                            <input type="text" wire:model="goalTargetValue" class="form-control w-full" placeholder="{{ __('e.g. 5 projects') }}" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Deadline') }}</label>
                            <input type="date" wire:model="goalDeadline" class="form-control w-full" />
                        </div>
                        <div class="col-span-12">
                            <label class="ti-form-label">{{ __('Description') }}</label>
                            <textarea wire:model="goalDescription" class="form-control w-full" rows="2"></textarea>
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAddGoal" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveGoal" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Save goal') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            @if(($canManageTeam ?? false) && $this->showAddReview && $selectedEmployeeId)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('Performance review (draft)') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-4">
                            <label class="ti-form-label">{{ __('Review period') }} <span class="text-danger">*</span></label>
                            <input type="text" wire:model="reviewPeriod" class="form-control w-full" placeholder="{{ __('Q1 2026') }}" />
                        </div>
                        <div class="col-span-6 md:col-span-2">
                            <label class="ti-form-label">{{ __('Score (0–10)') }}</label>
                            <input type="number" step="0.01" min="0" max="10" wire:model="reviewScore" class="form-control w-full" />
                        </div>
                        <div class="col-span-6 md:col-span-3">
                            <label class="ti-form-label">{{ __('Review date') }}</label>
                            <input type="date" wire:model="reviewedAt" class="form-control w-full" />
                        </div>
                        <div class="col-span-12">
                            <label class="ti-form-label">{{ __('Comments') }}</label>
                            <textarea wire:model="reviewComments" class="form-control w-full" rows="3"></textarea>
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAddReview" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveReview" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Save draft') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            @if(($canManageTeam ?? false) && $this->showAddFeedback && $selectedEmployeeId)
                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5 mb-6">
                    <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('Feedback') }}</h2>
                    <div class="grid grid-cols-12 gap-4">
                        <div class="col-span-12 md:col-span-4">
                            <label class="ti-form-label">{{ __('Type') }}</label>
                            <select wire:model="feedbackType" class="ti-form-select w-full">
                                <option value="manager">{{ __('Manager') }}</option>
                                <option value="peer">{{ __('Peer') }}</option>
                            </select>
                        </div>
                        <div class="col-span-12">
                            <label class="ti-form-label">{{ __('Content') }} <span class="text-danger">*</span></label>
                            <textarea wire:model="feedbackContent" class="form-control w-full" rows="3"></textarea>
                        </div>
                        <div class="col-span-12 flex justify-end gap-2">
                            <button type="button" wire:click="toggleAddFeedback" class="ti-btn ti-btn-secondary btn-wave">{{ __('Cancel') }}</button>
                            <button type="button" wire:click="saveFeedback" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Submit') }}</button>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Goals') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[80px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor">{{ __('Goal') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Target') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Deadline') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Status') }}</th>
                                            @if($canManageTeam ?? false)
                                                <th class="text-start text-defaulttextcolor">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($goals as $g)
                                            <tr wire:key="goal-{{ $g['id'] }}" class="hover:bg-gray-50">
                                                <td class="text-start font-medium text-slate-800">{{ $g['title'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $g['targetValue'] ?? '—' }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $g['deadline'] ?? '—' }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst($g['status']) }}</span>
                                                </td>
                                                @if($canManageTeam ?? false)
                                                    <td class="text-nowrap text-start">
                                                        @if($g['status'] === 'active')
                                                            <button type="button" wire:click="setGoalStatus({{ $g['id'] }}, 'achieved')" class="ti-btn ti-btn-sm ti-btn-success btn-wave">{{ __('Achieved') }}</button>
                                                            <button type="button" wire:click="setGoalStatus({{ $g['id'] }}, 'missed')" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave ms-1">{{ __('Missed') }}</button>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr><td colspan="{{ ($canManageTeam ?? false) ? 5 : 4 }}" class="text-center py-8 text-slate-500">{{ __('No goals for this employee.') }}</td></tr>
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
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Performance reviews') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[80px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor">{{ __('Period') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Reviewer') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Score') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Status') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Date') }}</th>
                                            @if($canManageTeam ?? false)
                                                <th class="text-start text-defaulttextcolor">{{ __('Actions') }}</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($reviews as $r)
                                            <tr wire:key="rev-{{ $r['id'] }}" class="hover:bg-gray-50">
                                                <td class="text-start font-medium text-slate-800">{{ $r['reviewPeriod'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $r['reviewerName'] ?: '—' }}</td>
                                                <td class="text-start">{{ $r['score'] !== null ? number_format((float) $r['score'], 2) : '—' }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst($r['status']) }}</span>
                                                </td>
                                                <td class="text-start text-sm text-slate-600">{{ $r['reviewedAt'] ?? '—' }}</td>
                                                @if($canManageTeam ?? false)
                                                    <td class="text-start">
                                                        @if($r['status'] === 'draft')
                                                            <button type="button" wire:click="submitReview({{ $r['id'] }})" class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 btn-wave">{{ __('Submit') }}</button>
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr><td colspan="{{ ($canManageTeam ?? false) ? 6 : 5 }}" class="text-center py-8 text-slate-500">{{ __('No reviews yet.') }}</td></tr>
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
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Feedback history') }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                            <div class="data-table-wrapper table-bordered overflow-auto relative min-h-[80px]">
                                <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                    <thead class="bg-light dark:bg-bodybg border-b border-defaultborder dark:border-defaultborder/10">
                                        <tr>
                                            <th class="text-start text-defaulttextcolor">{{ __('Type') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('From') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Date') }}</th>
                                            <th class="text-start text-defaulttextcolor">{{ __('Content') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($feedback as $f)
                                            <tr wire:key="fb-{{ $f['id'] }}" class="hover:bg-gray-50">
                                                <td class="text-start">{{ ucfirst($f['type']) }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $f['givenByName'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $f['createdAt'] }}</td>
                                                <td class="text-start text-sm max-w-md">{{ \Illuminate\Support\Str::limit($f['content'], 120) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center py-8 text-slate-500">{{ __('No feedback recorded.') }}</td></tr>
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
