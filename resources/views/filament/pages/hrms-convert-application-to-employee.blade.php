<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref'], $this->getPageClasses()))>
    <div class="main-content app-content hrms-ref-canvas">
        <div class="container-fluid px-3 px-md-4 pb-8">
            <x-reusable-page-breadcrumb :current="$breadcrumbLabel" class="mb-4 pt-1" />

            <x-alert type="{{ $this->alertType }}" message="{{ $this->alertMessage }}" :dismissible="true" :autoDismiss="false" />

            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-12 xl:col-span-10">
                    <div class="box hrms-ref-panel border border-slate-200/90 shadow-sm rounded-xl bg-white overflow-visible">
                        <div class="box-header hrms-ref-panel-head border-b border-slate-100 bg-white px-4 py-3 md:px-5">
                            <h5 class="box-title mb-0 text-slate-800 font-semibold text-base">{{ $boxTitle }}</h5>
                        </div>
                        <div class="box-body hrms-ref-panel-body px-4 py-5 md:px-5 space-y-6">
                            @php($app = $applicationModel ?? null)
                            @if(!$app)
                                <p class="text-danger">Application not found.</p>
                            @else
                                <div class="rounded-lg border border-slate-200 bg-slate-50/80 p-4">
                                    <h6 class="text-sm font-semibold text-slate-800 mb-3">From recruitment</h6>
                                    <dl class="grid grid-cols-12 gap-3 text-sm">
                                        <dt class="col-span-12 sm:col-span-3 text-slate-500">Candidate</dt>
                                        <dd class="col-span-12 sm:col-span-9 font-medium text-slate-900">{{ $app->candidate?->name ?? '—' }}</dd>
                                        <dt class="col-span-12 sm:col-span-3 text-slate-500">Email</dt>
                                        <dd class="col-span-12 sm:col-span-9">{{ $app->candidate?->email ?? '—' }}</dd>
                                        <dt class="col-span-12 sm:col-span-3 text-slate-500">Phone</dt>
                                        <dd class="col-span-12 sm:col-span-9">{{ $app->candidate?->phone ?? '—' }}</dd>
                                        <dt class="col-span-12 sm:col-span-3 text-slate-500">Job</dt>
                                        <dd class="col-span-12 sm:col-span-9">{{ $app->job?->title ?? '—' }}</dd>
                                        <dt class="col-span-12 sm:col-span-3 text-slate-500">Department</dt>
                                        <dd class="col-span-12 sm:col-span-9">{{ $app->job?->department?->name ?? '—' }}</dd>
                                    </dl>
                                </div>

                                @if(!$departmentId)
                                    <p class="text-danger text-sm">This job has no department; conversion cannot continue.</p>
                                @else
                                    <form wire:submit.prevent="submitConversion" class="hrms-convert-employee-form space-y-4">
                                        <div class="grid grid-cols-12 gap-x-6 gap-y-4">
                                            <div class="col-span-12 md:col-span-6">
                                                <label class="ti-form-label mb-2 block">Designation <span class="text-danger">*</span></label>
                                                <select wire:model.live="designationId" class="ti-form-select w-full @error('designationId') border-danger @enderror" required>
                                                    <option value="">Select designation…</option>
                                                    @foreach(($designations ?? collect()) as $d)
                                                        <option value="{{ $d->id }}">{{ $d->name }}</option>
                                                    @endforeach
                                                </select>
                                                @error('designationId')
                                                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="col-span-12 md:col-span-6">
                                                <label class="ti-form-label mb-2 block">Manager</label>
                                                <select wire:model="managerId" class="ti-form-select w-full @error('managerId') border-danger @enderror">
                                                    <option value="">— None —</option>
                                                    @foreach(($managers ?? collect()) as $m)
                                                        <option value="{{ $m->id }}">{{ $m->lastName }}, {{ $m->firstName }} ({{ $m->employeeCode }})</option>
                                                    @endforeach
                                                </select>
                                                @error('managerId')
                                                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="col-span-12 md:col-span-6">
                                                <label class="ti-form-label mb-2 block">Joining date <span class="text-danger">*</span></label>
                                                <input type="date" wire:model="joiningDate" class="ti-form-select w-full @error('joiningDate') border-danger @enderror" required />
                                                @error('joiningDate')
                                                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="col-span-12 md:col-span-6">
                                                <label class="ti-form-label mb-2 block">Employment type <span class="text-danger">*</span></label>
                                                <select wire:model="employmentType" class="ti-form-select w-full @error('employmentType') border-danger @enderror" required>
                                                    <option value="full_time">Full time</option>
                                                    <option value="part_time">Part time</option>
                                                    <option value="contract">Contract</option>
                                                    <option value="intern">Intern</option>
                                                </select>
                                                @error('employmentType')
                                                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                            <div class="col-span-12">
                                                <label class="ti-form-label mb-2 block">Account password (optional)</label>
                                                <input type="password" wire:model="password" autocomplete="new-password" class="form-control w-full max-w-md @error('password') border-danger @enderror" placeholder="Leave blank to auto-generate a temporary password" />
                                                <p class="text-xs text-slate-500 mt-1">If left blank, a one-time password is generated and shown after success (share securely).</p>
                                                @error('password')
                                                    <p class="text-danger text-sm mt-1">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                                            <button type="submit" wire:loading.attr="disabled" class="ti-btn hrms-ref-btn-primary !border-0 btn-wave shadow-sm">
                                                <span wire:loading.remove wire:target="submitConversion">Convert to employee</span>
                                                <span wire:loading wire:target="submitConversion">Working…</span>
                                            </button>
                                            <a href="{{ \App\Filament\Pages\HrmsRecruitmentPipeline::getUrl() }}" class="ti-btn hrms-form-outline-action bg-white dark:bg-bodybg border border-defaultborder dark:border-defaultborder/10 text-defaulttextcolor btn-wave inline-flex items-center justify-center gap-1.5 shadow-sm shrink-0">
                                                <i class="ri-arrow-left-line me-1"></i>Back to pipeline
                                            </a>
                                        </div>
                                    </form>
                                @endif
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>
