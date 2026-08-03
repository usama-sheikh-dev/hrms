@php
    /** @var \App\Models\HrmsLeaveRequest $leave */
    $status = (string) ($leave->status ?? '');
    $badgeClass = match ($status) {
        'approved' => 'badge bg-success/10 text-success',
        'pending' => 'badge bg-warning/10 text-warning',
        'rejected' => 'badge bg-danger/10 text-danger',
        'cancelled' => 'badge bg-slate-200 text-slate-700',
        default => 'badge bg-secondary/10 text-secondary',
    };
    $employeeName = $leave->employee?->full_name ?? '';
@endphp

{{-- Match registration_sys view pages: Home crumb, Edit/Back, stacked boxes, label/p fields --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ __('Leave details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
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
                            </div>
                        </div>
                    </div>

                    @if(filled($leave->approvedAt) || filled($leave->approvalNote) || filled($leave->recordedByName))
                        <div class="box mt-4">
                            <div class="box-header">
                                <div class="box-title">{{ __('Record & approval') }}</div>
                            </div>
                            <div class="box-body">
                                <div class="grid grid-cols-12 gap-4">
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
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="box mt-4">
                        <div class="box-header">
                            <div class="box-title">{{ __('Supporting document') }}</div>
                        </div>
                        <div class="box-body">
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
                                <p class="mb-0 mt-1">
                                    <i class="ri-attachment-2 me-1" aria-hidden="true"></i>{{ $leave->attachmentFileName }}
                                </p>
                            @else
                                <p class="mt-1 mb-0">{{ __('No attachment uploaded.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
