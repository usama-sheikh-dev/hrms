{{-- Job posting detail — wireframe-aligned view + applicants --}}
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
                    @if($editUrl ?? null)
                        <a href="{{ $editUrl }}" class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center shadow-sm">
                            <i class="ri-edit-line me-1"></i>Edit posting
                        </a>
                    @endif
                </x-slot>
            </x-reusable-page-breadcrumb>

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
                                'Centre / department' => $job->department?->name ?? '—',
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
                            'How to apply' => $job->applicationInstructions,
                        ] as $heading => $text)
                            @if(filled($text))
                                <div class="mb-3">
                                    <h3 class="text-sm font-semibold text-slate-700">{{ $heading }}</h3>
                                    <div class="text-sm text-slate-600 whitespace-pre-line">{{ $text }}</div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                <div class="box-header border-b border-slate-100 px-4 py-3 md:px-5 flex flex-wrap items-center justify-between gap-3">
                    <h5 class="box-title mb-0 font-semibold">Applicants</h5>
                    <div class="flex gap-2 items-center">
                        <input type="search" wire:model.live.debounce.300ms="applicantSearch" class="form-control text-sm" placeholder="Search applicants…" style="max-width: 240px;" />
                        <a href="{{ $pipelineUrl }}" class="ti-btn ti-btn-sm ti-btn-secondary btn-wave">Open pipeline</a>
                    </div>
                </div>
                <div class="box-body px-4 py-4 md:px-5">
                    <div class="table-responsive">
                        <table class="ti-custom-table ti-striped-table ti-custom-table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Phone</th>
                                    <th>Stage</th>
                                    <th>Applied</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($applicants as $app)
                                    <tr wire:key="app-{{ $app->id }}">
                                        <td>{{ $app->candidate?->name ?? '—' }}</td>
                                        <td>{{ $app->candidate?->email ?? '—' }}</td>
                                        <td>{{ $app->candidate?->phone ?? '—' }}</td>
                                        <td><span class="badge bg-slate-100 text-slate-700">{{ $this->applicantStageLabel($app->stage) }}</span></td>
                                        <td class="text-sm">{{ $app->appliedAt?->format('Y-m-d') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-6 text-slate-500">No applicants yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($applicants->hasPages())
                        <div class="mt-3">{{ $applicants->links() }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
