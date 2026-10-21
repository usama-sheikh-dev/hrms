{{-- Job posting detail — same shell + stacked boxes as Leave / Sanctioned Strength views --}}
@php
    /** @var \App\Models\HrmsJob $job */
    $statusBadgeClass = \App\Support\HrmsJobPosting::statusBadgeClass((string) ($job->status ?? ''));
    $selectedChannelLabels = collect($publishChannels ?? [])
        ->filter(fn (array $ch): bool => (bool) ($job->{$ch['field']} ?? false))
        ->pluck('label')
        ->values()
        ->all();
    $descriptionBlocks = [
        __('Overview / summary') => $job->summary,
        __('Key responsibilities') => $job->responsibilities,
        __('Requirements') => $job->requirements,
        __('Qualifications') => $job->qualifications,
        __('Preferred skills') => $job->preferredSkills,
        __('Benefits') => $job->benefits,
    ];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-record-view-page', 'hrms-job-view-page'], method_exists($this, 'getPageClasses') ? $this->getPageClasses() : []))>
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
                    <a
                        href="{{ $downloadUrl }}"
                        class="ti-btn ti-btn-secondary btn-wave"
                        x-on:click="
                            if (window.showLoadingModal) {
                                window.showLoadingModal(@js(__('Preparing your PDF…')));
                            }
                            setTimeout(function () {
                                if (window.hideLoadingModal) {
                                    window.hideLoadingModal();
                                }
                            }, 4000);
                        "
                    >
                        <i class="ri-download-line me-1"></i>{{ __('Download') }}
                    </a>
                    <button
                        type="button"
                        wire:click="printAnnouncement"
                        wire:loading.attr="disabled"
                        wire:target="printAnnouncement"
                        x-on:click="window.showLoadingModal && window.showLoadingModal(@js(__('Preparing print…')))"
                        class="ti-btn ti-btn-secondary btn-wave inline-flex items-center"
                    >
                        <i class="ri-printer-line me-1" wire:loading.remove wire:target="printAnnouncement"></i>
                        <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="printAnnouncement"></i>
                        <span wire:loading.remove wire:target="printAnnouncement">{{ __('Print') }}</span>
                        <span wire:loading wire:target="printAnnouncement">{{ __('Opening…') }}</span>
                    </button>
                    @if(($canEdit ?? false) && $job->status !== 'open')
                        <button
                            type="button"
                            wire:click="updatePostingStatus('open')"
                            wire:loading.attr="disabled"
                            class="ti-btn ti-btn-primary btn-wave"
                        >
                            <i class="ri-send-plane-line me-1"></i>{{ __('Publish') }}
                        </button>
                    @endif
                    <x-hrms.view-page-actions
                        :edit-url="$editUrl ?? null"
                        :list-url="$listUrl"
                        edit-label="Edit posting"
                    />
                </x-slot>
            </x-reusable-page-breadcrumb>

            @include('filament.resources.hrms.jobs.partials.job-record-header', [
                'job' => $job,
                'statusLabel' => $statusLabel ?? '',
                'recordLabel' => __('Job Posting'),
            ])

            <x-alert
                :type="$this->alertType ?? ''"
                :message="$this->alertMessage ?? ''"
                :dismissible="true"
                :autoDismiss="true"
            />

            {{-- Match leave / sanctioned-strength stacked boxes (no custom panel chrome). --}}
            <div class="grid grid-cols-12 gap-x-6 mt-4">
                <div class="col-span-12">
                    <div class="box !mb-0">
                        <div class="box-body">
                            <x-record-section-head icon="ri-briefcase-line" :title="__('Position details')">
                                <x-slot name="actions">
                                    <span class="badge {{ $statusBadgeClass }} rounded px-2 py-0.5 text-xs">{{ $statusLabel }}</span>
                                </x-slot>
                            </x-record-section-head>
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Job title')" :value="$job->title" :colSpan="2" />
                                <x-hrms.detail-field :label="__('Reference code')">
                                    @if(filled($job->jobCode))
                                        <code class="text-primary">{{ $job->jobCode }}</code>
                                    @else
                                        N/A
                                    @endif
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('BPS scale')" :value="$job->bps" />
                                <x-hrms.detail-field
                                    :label="__('Vacancies')"
                                    :value="$job->positionsCount !== null ? (string) $job->positionsCount : null"
                                />
                                <x-hrms.detail-field :label="__('Closing date')">
                                    {{ $job->closesAt?->format('d M Y') ?? 'N/A' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Location')" :value="$job->location" />
                                <x-hrms.detail-field :label="__('Appointment mode')" :value="$job->appointmentModeName()" />
                                <x-hrms.detail-field :label="__('Experience level')" :value="$job->experienceLevelName()" />
                                <x-hrms.detail-field
                                    :label="__('Minimum experience (years)')"
                                    :value="$job->minimumExperienceYears !== null ? (string) $job->minimumExperienceYears : null"
                                />
                                <x-hrms.detail-field :label="__('Published')">
                                    {{ $job->publishedAt?->format('d M Y') ?? 'N/A' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Last updated')">
                                    {{ $job->updatedAt?->format('d M Y') ?? 'N/A' }}
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>

                    <div class="box !mb-0 mt-4">
                        <div class="box-body">
                            <x-record-section-head icon="ri-file-text-line" :title="__('Job description')" />
                            @foreach($descriptionBlocks as $heading => $text)
                                <div @class(['mb-4' => ! $loop->last])>
                                    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ $heading }}</label>
                                    <p class="mt-1 mb-0 text-sm text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-wrap">{{ filled($text) ? $text : 'N/A' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="box !mb-0 mt-4">
                        <div class="box-body">
                            <x-record-section-head icon="ri-send-plane-line" :title="__('Publishing')" />
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Application email')">
                                    @if(filled($job->applicationEmail))
                                        <a href="mailto:{{ $job->applicationEmail }}" class="text-primary hover:underline">{{ $job->applicationEmail }}</a>
                                    @else
                                        N/A
                                    @endif
                                </x-hrms.detail-field>
                                <x-hrms.detail-field
                                    :label="__('Publish channels')"
                                    :value="$selectedChannelLabels !== [] ? implode(', ', $selectedChannelLabels) : null"
                                    :empty="__('No publish channels selected.')"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')

    {{-- Styles last so a leading <style> cannot steal wire:id from the Livewire root. --}}
    @include('partials.record-detail-styles')
    <style>
        .hrms-job-view-page .ir-record-page .box {
            margin-bottom: 0 !important;
        }
        .hrms-job-view-page .ir-record-page .box-body {
            padding-block: 1rem !important;
        }
        .hrms-job-view-page .ir-record-page .hrms-detail-field__value {
            margin-top: 0.25rem !important;
        }
    </style>
</div>
