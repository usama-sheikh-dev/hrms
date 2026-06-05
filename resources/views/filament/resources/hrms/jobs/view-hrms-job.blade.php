{{-- Job posting detail — mirrors create/edit form sections and fields --}}

@php

    /** @var \App\Models\HrmsJob $job */

    $display = static fn (mixed $value): string => filled($value) ? (string) $value : '—';

    $displayInt = static fn (?int $value): string => $value !== null ? (string) $value : '—';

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

                        <i class="ri-download-line me-1"></i>Download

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



            <div class="space-y-5">

                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">

                    <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">

                        <div class="flex flex-wrap items-center justify-between gap-2">

                            <h2 class="box-title font-semibold text-slate-800 mb-0">Position details</h2>

                            <span class="badge bg-primary/10 text-primary rounded px-2 py-0.5 text-xs">{{ $statusLabel }}</span>

                        </div>

                    </div>

                    <div class="box-body px-4 py-4 md:px-5 md:py-5">

                        <dl class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-x-10 gap-y-5 text-sm">

                            <div class="md:col-span-2 xl:col-span-3">

                                <dt class="text-xs font-semibold uppercase text-slate-500">Job title</dt>

                                <dd class="mt-1 font-semibold text-slate-900 text-base">{{ $display($job->title) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Reference code</dt>

                                <dd class="mt-1 font-medium text-slate-800">

                                    @if(filled($job->jobCode))

                                        <code class="text-primary">{{ $job->jobCode }}</code>

                                    @else

                                        —

                                    @endif

                                </dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">BPS scale</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $display($job->bps) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Vacancies</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $displayInt($job->positionsCount) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Closing date</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $job->closesAt?->format('d M Y') ?? '—' }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Location</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $display($job->location) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Appointment mode</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $display($job->employmentType) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Experience level</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $display($job->experienceLevel) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Minimum experience (years)</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $displayInt($job->minimumExperienceYears) }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Published</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $job->publishedAt?->format('d M Y') ?? '—' }}</dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Last updated</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $job->updatedAt?->format('d M Y') ?? '—' }}</dd>

                            </div>

                        </dl>

                    </div>

                </div>



                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">

                    <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">

                        <h2 class="box-title font-semibold text-slate-800 mb-0">Job description</h2>

                    </div>

                    <div class="box-body px-4 py-4 md:px-5 md:py-5 space-y-5">

                        @foreach([

                            'Overview / summary' => $job->summary,

                            'Key responsibilities' => $job->responsibilities,

                            'Requirements' => $job->requirements,

                            'Qualifications' => $job->qualifications,

                            'Preferred skills' => $job->preferredSkills,

                            'Benefits' => $job->benefits,

                        ] as $heading => $text)

                            <div>

                                <h3 class="text-xs font-semibold uppercase text-slate-500 mb-2">{{ $heading }}</h3>

                                <div class="text-sm text-slate-700 whitespace-pre-line rounded-lg border border-slate-100 bg-slate-50/60 px-4 py-3 min-h-[3rem]">

                                    {{ filled($text) ? $text : '—' }}

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>



                <div class="box hrms-ref-panel border border-slate-200/90 rounded-xl bg-white overflow-hidden">

                    <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5">

                        <h2 class="box-title font-semibold text-slate-800 mb-0">Publishing</h2>

                    </div>

                    <div class="box-body px-4 py-4 md:px-5 md:py-5 space-y-5">

                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5 text-sm">

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Application email</dt>

                                <dd class="mt-1 font-medium text-slate-800">

                                    @if(filled($job->applicationEmail))

                                        <a href="mailto:{{ $job->applicationEmail }}" class="text-primary hover:underline">{{ $job->applicationEmail }}</a>

                                    @else

                                        —

                                    @endif

                                </dd>

                            </div>

                            <div>

                                <dt class="text-xs font-semibold uppercase text-slate-500">Publish summary</dt>

                                <dd class="mt-1 font-medium text-slate-800">{{ $publishSummary }}</dd>

                            </div>

                        </dl>



                        @php
                            $selectedChannels = collect($publishChannels)->filter(
                                fn (array $ch): bool => (bool) ($job->{$ch['field']} ?? false)
                            );
                        @endphp

                        <div>
                            <h3 class="text-xs font-semibold uppercase text-slate-500 mb-3">Publish channels</h3>
                            @if($selectedChannels->isNotEmpty())
                                <ul class="list-none p-0 m-0 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                                    @foreach($selectedChannels as $ch)
                                        <li class="rounded-lg border border-emerald-200 bg-emerald-50/50 p-3">
                                            <p class="font-medium text-slate-800 mb-1">{{ $ch['label'] }}</p>
                                            <p class="text-xs text-slate-500 mb-0">{{ $ch['hint'] }}</p>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="text-sm text-slate-500 mb-0">No publish channels selected.</p>
                            @endif
                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')

</div>

