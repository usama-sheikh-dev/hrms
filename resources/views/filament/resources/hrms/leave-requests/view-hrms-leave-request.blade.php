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

{{-- Match employee/org-unit view pages: Dashboard crumb + Back/Edit, stacked boxes with mt-0 --}}
<div>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">View</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <x-hrms.view-page-actions :edit-url="$editUrl ?? null" :list-url="$listUrl" />
                </div>
            </div>

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box mt-0">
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
                        <div class="box mt-0">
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

                    <div class="box mt-0">
                        <div class="box-header">
                            <div class="box-title">{{ __('Supporting document') }}</div>
                        </div>
                        <div class="box-body">
                            @if(filled($leave->attachmentFilePath) && filled($leave->attachmentFileName))
                                @php
                                    $downloadUrl = route('file.download', ['path' => $leave->attachmentFilePath]);
                                    $canDownload = \App\Support\Hrms::canDownloadStoredFiles();
                                @endphp
                                <div class="grid grid-cols-12 gap-4">
                                    <x-hrms.detail-field :label="__('File name')" :value="$leave->attachmentFileName" />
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
                                <div class="grid grid-cols-12 gap-4">
                                    <x-hrms.detail-field :label="__('File name')" :value="$leave->attachmentFileName" />
                                </div>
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
