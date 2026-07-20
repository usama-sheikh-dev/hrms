@php
    $employee = filled($this->actionEmployeeId ?? null)
        ? \App\Models\HrmsEmployee::query()->with('documents')->find($this->actionEmployeeId)
        : null;
    $existingDocuments = $employee?->documents ?? collect();
    $hasPending = count($this->pendingDocumentTypes ?? []) > 0;
    $hasExisting = $existingDocuments->isNotEmpty();
    $showTable = $hasPending || $hasExisting;
@endphp

<div class="flex items-start justify-between gap-3 mb-4">
    <div class="flex items-center gap-2 min-w-0">
        <button type="button" class="ti-btn ti-btn-sm ti-btn-soft-secondary" wire:click="backToEmployeeMoreActionsPicker" title="{{ __('Back') }}">
            <i class="ri-arrow-left-line"></i>
        </button>
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Service & Education & Training Documents') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
    </div>
    <button type="button" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors" wire:click="closeEmployeeActionModal" title="{{ __('Close') }}">
        <i class="ri-close-line text-xl"></i>
    </button>
</div>

<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4">
    <x-reusable-text-field wireModel="documentsForm.empNumber" :label="__('File Number')" errorKey="documentsForm.empNumber" :placeholder="__('Unique employee ID if assigned')" :colSpan="$twoCol" />
    <x-hrms.form-select-field wireModel="documentsForm.qualificationId" :label="__('Highest Qualification')" errorKey="documentsForm.qualificationId" :colSpan="$twoCol">
        <option value="">{{ __('Select highest qualification') }}</option>
        @foreach($this->qualificationOptions as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </x-hrms.form-select-field>
    <x-reusable-text-field wireModel="documentsForm.degreeName" :label="__('Name of Degree')" errorKey="documentsForm.degreeName" :placeholder="__('e.g. BS Computer Science')" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="documentsForm.specialization" :label="__('Specialization')" errorKey="documentsForm.specialization" :placeholder="__('Field of specialization')" :colSpan="$twoCol" />
    <x-reusable-text-field wireModel="documentsForm.technicalQualification" :label="__('Technical Qualification / Courses (If any)')" errorKey="documentsForm.technicalQualification" colSpan="col-span-12" />
</div>

<div class="hrms-pending-documents-field w-full mb-4">
    <div class="mb-3">
        <p class="ti-form-label mb-0.5">{{ __('Documents') }}</p>
        <p class="text-[11px] text-slate-500 mb-0">{{ __('Document Type and Document File are required for each row. PDF or image, max 5MB.') }}</p>
    </div>

    @if($showTable)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[520px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[42%]">{{ __('Document Type') }} <span class="text-danger">*</span></th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">{{ __('Document File') }} <span class="text-danger">*</span></th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 w-14"><span class="sr-only">{{ __('Remove') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($existingDocuments as $document)
                            <tr wire:key="existing-doc-{{ $document->id }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <input type="text" class="form-control w-full bg-slate-50" value="{{ $document->documentType }}" readonly />
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex items-center gap-2 text-sm">
                                        <span class="truncate" title="{{ $document->fileName }}">{{ $document->fileName }}</span>
                                        @if(filled($document->filePath))
                                            <button type="button" class="text-primary text-xs" onclick="window.openMediaPreview && window.openMediaPreview(@js($document->fileName), @js($document->filePath))">{{ __('View') }}</button>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <button type="button" wire:click="deleteEmployeeDocument({{ $document->id }})" class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger" title="{{ __('Remove document') }}">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                        @foreach($this->pendingDocumentTypes as $key => $type)
                            <tr wire:key="pending-doc-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <input type="text" wire:model.blur="pendingDocumentTypes.{{ $key }}" class="form-control w-full" placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}" maxlength="100" />
                                    @error('pendingDocumentTypes.'.$key)<span class="text-danger text-xs mt-1 block">{{ $message }}</span>@enderror
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <x-reusable-file-upload wireModel="pendingDocumentFiles.{{ $key }}" :hideLabel="true" :compact="true" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" maxSize="5MB" colSpan="" />
                                    @error('pendingDocumentFiles.'.$key)<span class="text-danger text-xs mt-1 block">{{ $message }}</span>@enderror
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <button type="button" wire:click="removePendingDocument('{{ $key }}')" class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"><i class="ri-delete-bin-line"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No documents added yet.') }}</p>
        </div>
    @endif

    <button type="button" wire:click="addPendingDocument" class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3">
        <i class="ri-add-line me-1"></i>{{ __('Add document') }}
    </button>
</div>

<div class="flex justify-end gap-2">
    <button type="button" class="ti-btn ti-btn-secondary btn-wave" wire:click="closeEmployeeActionModal">{{ __('Close') }}</button>
    <button type="button" class="ti-btn ti-btn-primary !border-0 btn-wave" wire:click="saveDocumentsAction" wire:loading.attr="disabled">{{ __('Save') }}</button>
</div>
