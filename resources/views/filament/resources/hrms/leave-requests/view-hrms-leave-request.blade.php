@php
    /** @var \App\Models\HrmsLeaveRequest $leave */
    $fieldGrid = 'hrms-detail-dl grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5';
    $status = (string) ($leave->status ?? '');
    $badgeClass = match ($status) {
        'approved' => 'badge bg-success/10 text-success',
        'pending' => 'badge bg-warning/10 text-warning',
        'rejected' => 'badge bg-danger/10 text-danger',
        'cancelled' => 'badge bg-slate-200 text-slate-700',
        default => 'badge bg-secondary/10 text-secondary',
    };
    $employeeName = trim(($leave->employee?->firstName ?? '').' '.($leave->employee?->lastName ?? ''));
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                @if(filled($editUrl ?? null))
                    <x-slot name="actions">
                        <div class="btn-list flex flex-wrap items-center justify-end gap-2">
                            <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave hrms-page-create-btn">
                                <i class="ri-edit-line me-1"></i>{{ __('Edit') }}
                            </a>
                        </div>
                    </x-slot>
                @endif
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-5">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Leave details') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Employee')" :value="$employeeName !== '' ? $employeeName : null" />
                                <x-hrms.detail-field :label="__('Employee code')" :value="$leave->employee?->employeeCode" />
                                <x-hrms.detail-field :label="__('Leave type')" :value="$leaveTypeSummary" />
                                <x-hrms.detail-field :label="__('Status')">
                                    <span class="{{ $badgeClass }}">{{ ucfirst($status ?: '—') }}</span>
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('From date')">
                                    {{ $leave->startDate?->format('M j, Y') ?? '—' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('To date')">
                                    {{ $leave->endDate?->format('M j, Y') ?? '—' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Period of leave (days)')" :value="filled($leave->totalDays) ? (string) $leave->totalDays : null" />
                                <x-hrms.detail-field :label="__('Reason / details')" col-span="2">{{ $leave->reason ?: '—' }}</x-hrms.detail-field>
                            </dl>
                        </div>
                    </div>
                </div>

                @if(filled($leave->approvedAt) || filled($leave->approvalNote) || filled($leave->recordedByName))
                    <div class="col-span-12">
                        <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                            <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                                <h5 class="box-title mb-0 font-semibold">{{ __('Record & approval') }}</h5>
                            </div>
                            <div class="box-body px-4 py-4 md:px-5">
                                <dl class="{{ $fieldGrid }} mb-0">
                                    <x-hrms.detail-field :label="__('Recorded')">
                                        {{ $leave->createdAt?->format('M j, Y h:i A') ?? '—' }}
                                    </x-hrms.detail-field>
                                    <x-hrms.detail-field :label="__('Recorded by')" :value="$leave->recordedByName" />
                                    @if(filled($leave->approvedAt))
                                        <x-hrms.detail-field :label="__('Approved at')">
                                            {{ $leave->approvedAt?->format('M j, Y h:i A') ?? '—' }}
                                        </x-hrms.detail-field>
                                    @endif
                                    @if(filled($leave->approvalNote))
                                        <x-hrms.detail-field :label="__('Approval note')" col-span="2">{{ $leave->approvalNote }}</x-hrms.detail-field>
                                    @endif
                                </dl>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">
                        <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 font-semibold">{{ __('Supporting document') }}</h5>
                        </div>
                        <div class="box-body px-4 py-4 md:px-5">
                            @if(filled($leave->attachmentFilePath) && filled($leave->attachmentFileName))
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2 text-primary hover:underline font-normal"
                                    onclick="window.openMediaPreview && window.openMediaPreview(@js($leave->attachmentFileName), @js($leave->attachmentFilePath))"
                                >
                                    <i class="ri-attachment-2 text-lg" aria-hidden="true"></i>
                                    <span>{{ $leave->attachmentFileName }}</span>
                                </button>
                            @elseif(filled($leave->attachmentFileName))
                                <p class="mb-0 text-sm text-slate-600">
                                    <i class="ri-attachment-2 me-1" aria-hidden="true"></i>{{ $leave->attachmentFileName }}
                                </p>
                            @else
                                <p class="text-sm text-slate-500 mb-0">{{ __('No attachment uploaded.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
