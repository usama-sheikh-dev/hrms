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
    $reasonText = $leave->displayReason();
    $showRecordSection = filled($leave->approvedAt) || filled($leave->approvalNote) || filled($leave->recordedByName) || filled($leave->createdAt);
@endphp

{{-- Same shell + record header as Employee / Organization view pages --}}
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-leave-view-page'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid ir-record-page ad-page hrms-employee-record-top px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                root-label="Home"
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="!mb-3"
            >
                <x-slot name="actions">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.resources.hrms.leave-requests.partials.leave-request-record-header', [
                'leave' => $leave,
                'leaveTypeSummary' => $leaveTypeSummary ?? '',
                'recordLabel' => __('Leave Record'),
            ])

            {{-- Match org-unit / employee stacked boxes (no ir-sections gap). --}}
            <div class="grid grid-cols-12 gap-x-6 mt-4">
                <div class="col-span-12">
                    <div class="box !mb-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Leave Details') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-x-6 gap-y-3">
                                <x-hrms.detail-field :label="__('Employee')" :value="$employeeName !== '' ? $employeeName : null" />
                                <x-hrms.detail-field :label="__('Employee Code')" :value="$leave->employee?->employeeCode" />
                                <x-hrms.detail-field :label="__('Leave Type')" :value="$leaveTypeSummary" />
                                <x-hrms.detail-field :label="__('Status')">
                                    <span class="{{ $badgeClass }}">{{ ucfirst($status ?: '—') }}</span>
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Leave Dates')">
                                    {{ $leave->displayDateRange() }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Period of Leave (Days)')" :value="filled($leave->totalDays) ? (string) $leave->totalDays : null" />
                                <x-hrms.detail-field :label="__('Reason / Details')" col-span="2">{{ $reasonText !== '' ? $reasonText : '—' }}</x-hrms.detail-field>

                                @if($showRecordSection)
                                    <x-hrms.detail-field :label="__('Recorded')">
                                        {{ \display_datetime($leave->createdAt) }}
                                    </x-hrms.detail-field>
                                    <x-hrms.detail-field :label="__('Recorded By')" :value="$leave->displayRecordedByName()" />
                                    @if(filled($leave->approvedAt))
                                        <x-hrms.detail-field :label="__('Approved At')">
                                            {{ $leave->approvedAt?->format('M j, Y h:i A') ?? '—' }}
                                        </x-hrms.detail-field>
                                    @endif
                                    @if(filled($leave->approvalNote))
                                        <x-hrms.detail-field :label="__('Approval Note')" col-span="2">{{ $leave->approvalNote }}</x-hrms.detail-field>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="box !mb-0 mt-4">
                        <div class="box-header">
                            <div class="box-title">{{ __('Supporting Document') }}</div>
                        </div>
                        <div class="box-body">
                            @if(filled($leave->attachmentFilePath) && filled($leave->attachmentFileName))
                                @php
                                    $downloadUrl = route('file.download', ['path' => $leave->attachmentFilePath]);
                                    $canDownload = \App\Support\Hrms::canDownloadStoredFiles();
                                @endphp
                                <div class="grid grid-cols-12 gap-x-6 gap-y-3">
                                    <x-hrms.detail-field :label="__('File Name')" :value="$leave->attachmentFileName" />
                                </div>
                                <div class="mt-3 flex items-center gap-2 flex-wrap">
                                    <button
                                        type="button"
                                        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave"
                                        onclick="window.openMediaPreview && window.openMediaPreview(@js($leave->attachmentFileName), @js($leave->attachmentFilePath))"
                                    >
                                        <i class="ri-eye-line me-1"></i>{{ __('View') }}
                                    </button>
                                    @if($canDownload && $downloadUrl)
                                        <a href="{{ $downloadUrl }}" class="ti-btn ti-btn-sm ti-btn-primary btn-wave">
                                            <i class="ri-download-2-line me-1"></i>{{ __('Download') }}
                                        </a>
                                    @endif
                                </div>
                            @elseif(filled($leave->attachmentFileName))
                                <div class="grid grid-cols-12 gap-x-6 gap-y-3">
                                    <x-hrms.detail-field :label="__('File Name')" :value="$leave->attachmentFileName" />
                                </div>
                            @else
                                <p class="mt-0 mb-0 text-sm text-textmuted">{{ __('No attachment uploaded.') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <x-media-preview-modal />

    @include('filament.resources.hrms.partials.livewire-page-tail')

    {{-- Styles last so a leading <style> cannot steal wire:id from the Livewire root. --}}
    @include('partials.record-detail-styles')
    <style>
        /* Leave view: theme .box mb-6 + ir-sections gap stacked too much empty space. */
        .hrms-leave-view-page .ir-record-page .box {
            margin-bottom: 0 !important;
        }
        .hrms-leave-view-page .ir-record-page .box-header {
            padding-block: 0.75rem !important;
            min-height: 0 !important;
        }
        .hrms-leave-view-page .ir-record-page .box-body {
            padding-block: 1rem !important;
        }
        .hrms-leave-view-page .ir-record-page .hrms-detail-field__value {
            margin-top: 0.25rem !important;
        }
    </style>
</div>
