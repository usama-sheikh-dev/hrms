{{-- Job posting detail --}}
@php
    /** @var \App\Models\HrmsJob $job */
@endphp
<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb
                :current="$breadcrumbLabel"
                :section-label="$sectionLabel"
                :section-url="$listUrl"
                class="mb-4 pt-1"
            >
                <x-slot name="actions">
                    <a href="{{ $listUrl }}" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back to list') }}
                    </a>
                    <button type="button" wire:click="downloadAnnouncement" class="ti-btn ti-btn-secondary btn-wave">
                        <i class="ri-download-line me-1"></i>Download announcement
                    </button>
                    @if($canEdit ?? false)
                        @if($job->status === 'open')
                            <button type="button" wire:click="updatePostingStatus('on_hold')" wire:loading.attr="disabled" class="ti-btn ti-btn-secondary btn-wave">
                                Put on hold
                            </button>
                            <button type="button" wire:click="updatePostingStatus('closed')" wire:loading.attr="disabled" class="ti-btn ti-btn-secondary btn-wave">
                                Close posting
                            </button>
                        @elseif($job->status === 'on_hold')
                            <button type="button" wire:click="updatePostingStatus('open')" wire:loading.attr="disabled" class="ti-btn ti-btn-secondary btn-wave">
                                Resume posting
                            </button>
                            <button type="button" wire:click="updatePostingStatus('closed')" wire:loading.attr="disabled" class="ti-btn ti-btn-secondary btn-wave">
                                Close posting
                            </button>
                        @elseif(in_array($job->status, ['closed', 'draft'], true))
                            <button type="button" wire:click="updatePostingStatus('open')" wire:loading.attr="disabled" class="ti-btn ti-btn-primary !border-0 btn-wave shadow-sm">
                                <i class="ri-send-plane-line me-1"></i>Publish
                            </button>
                        @endif
                    @endif
                    @if($editUrl ?? null)
                        <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center shadow-sm">
                            <i class="ri-edit-line me-1"></i>Edit posting
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

            <x-alert
                type="{{ $this->alertType ?? '' }}"
                message="{{ $this->alertMessage ?? '' }}"
                :dismissible="true"
                :autoDismiss="true"
            />

            <div class="grid grid-cols-12 gap-6 mb-6">
                <div class="col-span-12">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-5">
                        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                            <div>
                                <h1 class="text-xl font-bold text-slate-900 mb-1">{{ $job->title }}</h1>
                                <p class="text-sm text-slate-600 mb-0">
                                    <code class="text-primary">{{ $job->jobCode ?? '—' }}</code>
                                    <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs ms-2">{{ $statusLabel }}</span>
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-12 gap-4 text-sm">
                            @foreach([
                                'BPS scale' => $job->bps ?? '—',
                                'Vacancies' => $job->positionsCount,
                                'Location' => $job->location ?? '—',
                                'Appointment mode' => $job->employmentType ?? '—',
                                'Experience' => trim(($job->experienceLevel ?? '—').($job->minimumExperienceYears !== null ? ' · '.$job->minimumExperienceYears.'+ years' : '')),
                                'Closing date' => $job->closesAt?->format('d M Y') ?? '—',
                                'Published' => $job->publishedAt?->format('d M Y') ?? '—',
                            ] as $label => $value)
                                <div class="xl:col-span-3 lg:col-span-4 col-span-6">
                                    <p class="text-xs font-semibold uppercase text-slate-500 mb-1">{{ $label }}</p>
                                    <p class="text-slate-800 mb-0">{{ $value }}</p>
                                </div>
                            @endforeach
                            <div class="xl:col-span-3 lg:col-span-4 col-span-6">
                                <p class="text-xs font-semibold uppercase text-slate-500 mb-1">Application email</p>
                                <p class="text-slate-800 mb-0">
                                    @if(filled($job->applicationEmail))
                                        <a href="mailto:{{ $job->applicationEmail }}">{{ $job->applicationEmail }}</a>
                                    @else
                                        —
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-6">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-5 h-full">
                        <h2 class="text-base font-semibold text-slate-800 mb-2">Publishing channels</h2>
                        <p class="text-sm text-slate-600 mb-3">{{ $publishSummary }}</p>
                        <ul class="list-none p-0 m-0 space-y-2">
                            @foreach($publishChannels as $ch)
                                @php $on = (bool) ($job->{$ch['field']} ?? false); @endphp
                                <li class="flex justify-between items-center p-2 rounded border {{ $on ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/50' }}">
                                    <span class="font-medium text-slate-800">{{ $ch['label'] }}</span>
                                    <span class="text-xs {{ $on ? 'text-emerald-700' : 'text-slate-500' }}">{{ $on ? 'Published' : 'Not selected' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="col-span-12 lg:col-span-6">
                    <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl p-5 h-full">
                        <h2 class="text-base font-semibold text-slate-800 mb-3">Job description</h2>
                        @foreach([
                            'Overview' => $job->summary,
                            'Responsibilities' => $job->responsibilities,
                            'Requirements' => $job->requirements,
                            'Qualifications' => $job->qualifications,
                            'Preferred skills' => $job->preferredSkills,
                            'Benefits' => $job->benefits,
                        ] as $heading => $text)
                            @if(filled($text))
                                <div class="mb-3">
                                    <h3 class="text-sm font-semibold text-slate-700">{{ $heading }}</h3>
                                    <div class="text-sm text-slate-600 whitespace-pre-line">{{ $text }}</div>
                                </div>
                            @endif
                        @endforeach
                        @if(! filled($job->summary) && ! filled($job->responsibilities) && ! filled($job->requirements) && ! filled($job->qualifications) && ! filled($job->preferredSkills) && ! filled($job->benefits))
                            <p class="text-sm text-slate-500 mb-0">No description content added yet.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
