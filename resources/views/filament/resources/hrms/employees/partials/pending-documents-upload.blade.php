<div class="hrms-pending-documents-field w-full">
    <div class="mb-3">
        <p class="ti-form-label mb-0.5">{{ __('Supporting documents') }}</p>
        <p class="text-xs text-textmuted mb-0">
            {{ __('Optional. Upload CNIC, degrees, appointment letters, and other files (PDF, JPG, PNG — max 5 MB each).') }}
        </p>
    </div>

    @if(count($this->pendingDocumentTypes) > 0)
        <div class="rounded-lg border border-slate-200 overflow-hidden bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="ti-custom-table mb-0 w-full min-w-[520px]">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700 w-[42%]">
                                {{ __('Document type') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-start text-sm font-semibold text-slate-700">
                                {{ __('File') }} <span class="text-danger">*</span>
                            </th>
                            <th class="px-4 py-2.5 text-end text-sm font-semibold text-slate-700 w-14">
                                <span class="sr-only">{{ __('Remove') }}</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->pendingDocumentTypes as $key => $type)
                            <tr wire:key="pending-doc-{{ $key }}" class="border-t border-slate-100">
                                <td class="px-4 py-3 align-middle">
                                    <div class="hrms-pending-doc-input-cell">
                                        <input
                                            type="text"
                                            wire:model.blur="pendingDocumentTypes.{{ $key }}"
                                            class="form-control w-full hrms-pending-doc-text-input"
                                            placeholder="{{ __('e.g. CNIC, degree, appointment letter') }}"
                                            maxlength="100"
                                        />
                                        @error('pendingDocumentTypes.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="hrms-pending-doc-input-cell">
                                        <x-reusable-file-upload
                                            wireModel="pendingDocumentFiles.{{ $key }}"
                                            :hideLabel="true"
                                            :compact="true"
                                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                            maxSize="5MB"
                                            colSpan=""
                                        />
                                        @error('pendingDocumentFiles.'.$key)
                                            <span class="text-danger text-xs mt-1 block">{{ $message }}</span>
                                        @enderror
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle text-end">
                                    <div class="hrms-pending-doc-action-cell">
                                        <button
                                            type="button"
                                            wire:click="removePendingDocument('{{ $key }}')"
                                            wire:loading.attr="disabled"
                                            wire:target="removePendingDocument"
                                            class="ti-btn ti-btn-sm ti-btn-icon ti-btn-soft-danger"
                                            title="{{ __('Remove document') }}"
                                        >
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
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

    <button
        type="button"
        wire:click="addPendingDocument"
        wire:loading.attr="disabled"
        wire:target="addPendingDocument"
        class="ti-btn ti-btn-sm ti-btn-outline-primary btn-wave mt-3"
    >
        <i class="ri-add-line me-1"></i>{{ __('Add document') }}
    </button>
</div>
