{{-- Matches HRMS create forms: stacked .fi-section panels inside .hrms-ref-form-user-mgmt-layout (see filament/custom-styles). --}}
<form wire:submit.prevent="saveInterview" class="space-y-3 w-full min-w-0">
    <div class="fi-section">
        <div class="fi-section-header">
            <h3 class="fi-section-header-heading">Application</h3>
            <p class="fi-section-header-description">Select the job posting, then the candidate application for this interview.</p>
        </div>
        <div class="fi-section-content-ctn">
            <div class="fi-section-content grid grid-cols-12 gap-x-6 gap-y-4 w-full">
                <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                    <label class="ti-form-label mb-2 block" for="hrms-int-filter-job">Job posting <span class="text-danger">*</span></label>
                    <select
                        id="hrms-int-filter-job"
                        wire:model.live="filterJobId"
                        class="ti-form-select w-full @error('filterJobId') border-danger @enderror"
                    >
                        <option value="">Select job posting…</option>
                        @foreach(($jobs ?? collect()) as $j)
                            <option value="{{ $j->id }}">{{ $j->title }}</option>
                        @endforeach
                    </select>
                    @error('filterJobId')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                    <label class="ti-form-label mb-2 block" for="hrms-int-application">Application <span class="text-danger">*</span></label>
                    <select
                        id="hrms-int-application"
                        wire:model="applicationId"
                        class="ti-form-select w-full @error('applicationId') border-danger @enderror"
                    >
                        <option value="">Select application…</option>
                        @foreach(($applications ?? collect()) as $a)
                            <option value="{{ $a->id }}">
                                {{ $a->candidate?->name ?? 'Candidate #'.$a->candidateId }} — {{ ucfirst(str_replace('_', ' ', $a->stage)) }}
                            </option>
                        @endforeach
                    </select>
                    @error('applicationId')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    <div class="fi-section">
        <div class="fi-section-header">
            <h3 class="fi-section-header-heading">Interview details</h3>
            <p class="fi-section-header-description">Date and time, interviewer, and optional room or meeting link.</p>
        </div>
        <div class="fi-section-content-ctn">
            <div class="fi-section-content grid grid-cols-12 gap-x-6 gap-y-4 w-full">
                <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                    <label class="ti-form-label mb-2 block" for="hrms-int-scheduled-at">Date &amp; time <span class="text-danger">*</span></label>
                    <input
                        id="hrms-int-scheduled-at"
                        type="datetime-local"
                        wire:model="scheduledAt"
                        class="form-control w-full @error('scheduledAt') border-danger @enderror"
                        style="padding: 0.6rem 0.75rem !important;"
                    />
                    @error('scheduledAt')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12">
                    <label class="ti-form-label mb-2 block" for="hrms-int-interviewer">Interviewer <span class="text-danger">*</span></label>
                    <select
                        id="hrms-int-interviewer"
                        wire:model="interviewerId"
                        class="ti-form-select w-full @error('interviewerId') border-danger @enderror"
                    >
                        <option value="">Select interviewer…</option>
                        @foreach(($interviewers ?? collect()) as $e)
                            <option value="{{ $e->id }}">{{ $e->lastName }}, {{ $e->firstName }} ({{ $e->employeeCode }})</option>
                        @endforeach
                    </select>
                    @error('interviewerId')
                        <p class="text-danger text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="col-span-12">
                    <x-reusable-text-field
                        wireModel="location"
                        label="Location / meeting link"
                        :required="false"
                        errorKey="location"
                        placeholder="Room, address, or URL"
                        :maxlength="255"
                        colSpan="xl:col-span-12 lg:col-span-12 md:col-span-12 sm:col-span-12 col-span-12"
                    />
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.recruitment.partials.interview-schedule-form-footer')
</form>
