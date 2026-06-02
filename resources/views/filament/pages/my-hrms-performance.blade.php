{{-- ESS — My goals, reviews, self-assessment. --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb current="My performance" class="mb-4 pt-1">
                <x-slot name="actions">
                    @if($canManageTeam ?? false)
                        <a href="{{ $hrPerformanceUrl }}" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                            <i class="ri-team-line me-1"></i>{{ __('Team performance') }}
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <p class="text-sm text-slate-600 mb-4">
                {{ __('Track your goals, acknowledge manager reviews, and submit self-assessment.') }}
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
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Active goals') }}</p>
                        <p class="text-2xl font-bold text-slate-900 mb-0">{{ $activeGoals }}</p>
                    </div>
                </div>
                <div class="col-span-12 sm:col-span-6 xl:col-span-3">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4">
                        <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ __('Pending acknowledgment') }}</p>
                        <p class="text-2xl font-bold text-amber-700 mb-0">{{ $pendingAck }}</p>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('My goals') }}</h5>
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
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($goals as $g)
                                            <tr wire:key="my-goal-{{ $g['id'] }}" class="hover:bg-gray-50">
                                                <td class="text-start font-medium text-slate-800">
                                                    {{ $g['title'] }}
                                                    @if(filled($g['description']))
                                                        <p class="text-xs text-slate-500 font-normal mb-0 mt-1">{{ \Illuminate\Support\Str::limit($g['description'], 80) }}</p>
                                                    @endif
                                                </td>
                                                <td class="text-start text-sm text-slate-600">{{ $g['targetValue'] ?? '—' }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $g['deadline'] ?? '—' }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst($g['status']) }}</span>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="4" class="text-center py-8 text-slate-500">{{ __('No goals assigned yet.') }}</td></tr>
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
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Review history') }}</h5>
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
                                            <th class="text-start text-defaulttextcolor"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($reviews as $r)
                                            <tr wire:key="my-rev-{{ $r['id'] }}" class="hover:bg-gray-50">
                                                <td class="text-start font-medium text-slate-800">{{ $r['reviewPeriod'] }}</td>
                                                <td class="text-start text-sm text-slate-600">{{ $r['reviewerName'] ?: '—' }}</td>
                                                <td class="text-start">{{ $r['score'] !== null ? number_format((float) $r['score'], 2) : '—' }}</td>
                                                <td class="text-start">
                                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ ucfirst($r['status']) }}</span>
                                                </td>
                                                <td class="text-start text-nowrap">
                                                    @if($r['canAcknowledge'])
                                                        <button type="button" wire:click="acknowledgeReview({{ $r['id'] }})" class="ti-btn ti-btn-sm hrms-ref-btn-primary !border-0 btn-wave">{{ __('Acknowledge') }}</button>
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            </tr>
                                            @if(filled($r['comments']) && in_array($r['status'], ['submitted', 'acknowledged']))
                                                <tr wire:key="my-rev-c-{{ $r['id'] }}">
                                                    <td colspan="5" class="text-sm text-slate-600 bg-slate-50/80 py-2">
                                                        <strong>{{ __('Comments') }}:</strong> {{ $r['comments'] }}
                                                    </td>
                                                </tr>
                                            @endif
                                        @empty
                                            <tr><td colspan="5" class="text-center py-8 text-slate-500">{{ __('No performance reviews yet.') }}</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12 lg:col-span-6">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-4 md:p-5">
                        <h2 class="text-base font-semibold text-slate-800 mb-4">{{ __('Self-assessment') }}</h2>
                        <textarea wire:model="selfFeedbackContent" class="form-control w-full mb-3" rows="4" placeholder="{{ __('Brief self-assessment for the current period…') }}"></textarea>
                        <button type="button" wire:click="submitSelfFeedback" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave">{{ __('Save self-assessment') }}</button>
                    </div>
                </div>
            </div>

            @if($feedback->isNotEmpty())
                <div class="grid grid-cols-12 gap-6">
                    <div class="col-span-12">
                        <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                            <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                                <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ __('Feedback received') }}</h5>
                            </div>
                            <div class="box-body hrms-ref-panel-body px-3 py-4 md:px-5 md:py-5 bg-white">
                                <div class="data-table-wrapper table-bordered overflow-auto">
                                    <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                                        <thead class="bg-light border-b border-defaultborder">
                                            <tr>
                                                <th class="text-start">{{ __('Type') }}</th>
                                                <th class="text-start">{{ __('From') }}</th>
                                                <th class="text-start">{{ __('Date') }}</th>
                                                <th class="text-start">{{ __('Content') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($feedback as $f)
                                                <tr wire:key="my-fb-{{ $loop->index }}">
                                                    <td>{{ ucfirst($f['type']) }}</td>
                                                    <td>{{ $f['givenByName'] }}</td>
                                                    <td>{{ $f['createdAt'] }}</td>
                                                    <td class="text-sm">{{ $f['content'] }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
