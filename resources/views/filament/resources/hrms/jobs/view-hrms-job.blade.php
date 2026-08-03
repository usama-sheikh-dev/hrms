{{-- Job posting detail — registration_sys view pattern --}}

@php
    /** @var \App\Models\HrmsJob $job */
    $display = static fn (mixed $value): string => filled($value) ? (string) $value : '—';
    $displayInt = static fn (?int $value): string => $value !== null ? (string) $value : '—';
@endphp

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
                    <a href="{{ $downloadUrl }}" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ri-download-line me-1"></i>{{ __('Download') }}
                    </a>
                    @if(($canEdit ?? false) && $job->status !== 'open')
                        <button type="button" wire:click="updatePostingStatus('open')" wire:loading.attr="disabled" class="ti-btn ti-btn-primary !border-0 btn-wave">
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

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header flex items-center justify-between flex-wrap gap-2">
                            <div class="box-title">{{ __('Position details') }}</div>
                            <span class="badge bg-primary/10 text-primary">{{ $statusLabel }}</span>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4">
                                <x-hrms.detail-field :label="__('Job title')" col-span="2" :value="$job->title" />
                                <x-hrms.detail-field :label="__('Reference code')">
                                    @if(filled($job->jobCode))
                                        <code class="text-primary">{{ $job->jobCode }}</code>
                                    @else
                                        —
                                    @endif
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('BPS scale')" :value="$display($job->bps)" />
                                <x-hrms.detail-field :label="__('Vacancies')" :value="$displayInt($job->positionsCount)" />
                                <x-hrms.detail-field :label="__('Closing date')">
                                    {{ $job->closesAt?->format('d M Y') ?? '—' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Location')" :value="$display($job->location)" />
                                <x-hrms.detail-field :label="__('Appointment mode')" :value="$display($job->employmentType)" />
                                <x-hrms.detail-field :label="__('Experience level')" :value="$display($job->experienceLevel)" />
                                <x-hrms.detail-field :label="__('Minimum experience (years)')" :value="$displayInt($job->minimumExperienceYears)" />
                                <x-hrms.detail-field :label="__('Published')">
                                    {{ $job->publishedAt?->format('d M Y') ?? '—' }}
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Last updated')">
                                    {{ $job->updatedAt?->format('d M Y') ?? '—' }}
                                </x-hrms.detail-field>
                            </div>
                        </div>
                    </div>

                    <div class="box mt-4">
                        <div class="box-header">
                            <div class="box-title">{{ __('Job description') }}</div>
                        </div>
                        <div class="box-body space-y-4">
                            @foreach([
                                'Overview / summary' => $job->summary,
                                'Key responsibilities' => $job->responsibilities,
                                'Requirements' => $job->requirements,
                                'Qualifications' => $job->qualifications,
                                'Preferred skills' => $job->preferredSkills,
                                'Benefits' => $job->benefits,
                            ] as $heading => $text)
                                <div>
                                    <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ $heading }}</label>
                                    <p class="mt-1 mb-0 whitespace-pre-line">{{ filled($text) ? $text : '—' }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="box mt-4">
                        <div class="box-header">
                            <div class="box-title">{{ __('Publishing') }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 gap-4 mb-4">
                                <x-hrms.detail-field :label="__('Application email')">
                                    @if(filled($job->applicationEmail))
                                        <a href="mailto:{{ $job->applicationEmail }}" class="text-primary hover:underline">{{ $job->applicationEmail }}</a>
                                    @else
                                        —
                                    @endif
                                </x-hrms.detail-field>
                                <x-hrms.detail-field :label="__('Publish summary')" :value="$publishSummary" />
                            </div>

                            @php
                                $selectedChannels = collect($publishChannels)->filter(
                                    fn (array $ch): bool => (bool) ($job->{$ch['field']} ?? false)
                                );
                            @endphp

                            <div>
                                <label class="ti-form-label text-xs font-semibold text-textmuted mb-1">{{ __('Publish channels') }}</label>
                                @if($selectedChannels->isNotEmpty())
                                    <ul class="list-none p-0 m-0 mt-2 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                        @foreach($selectedChannels as $ch)
                                            <li class="bg-light dark:bg-bodybg p-3 rounded-md border border-defaultborder">
                                                <p class="font-medium mb-1">{{ $ch['label'] }}</p>
                                                <p class="text-xs text-textmuted mb-0">{{ $ch['hint'] }}</p>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-1 mb-0">{{ __('No publish channels selected.') }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
