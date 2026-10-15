@php
    $causeOptions = \App\Support\HrmsDeathCaseOptions::causeOptions();
    $causeValue = $this->deathCaseForm['deathCauseId'] ?? null;
    $epoch = (int) ($this->deathCaseFormEpoch ?? 0);
    $isEditing = filled($this->editingDeathCaseId ?? null);
    $existingDocument = $this->deathCaseExistingDocumentPath ?? null;
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Death Case') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button
            type="button"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
            wire:click="closeEmployeeActionModal"
            title="{{ __('Close') }}"
            aria-label="{{ __('Close') }}"
        >
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

@unless($this->employeeModuleCreateOnly ?? false)
    <h4 class="text-sm font-semibold text-slate-800 mb-3">
        {{ $isEditing ? __('Edit death case') : __('Record death case') }}
    </h4>
@endunless
<style>
    .hrms-death-case-form .hrms-file-picker-hint,
    .hrms-death-case-form .form-text.hrms-file-picker-hint {
        display: inline-block !important;
        margin-top: 0.25rem;
        font-size: 0.7125rem;
        font-weight: 400;
        color: #6e829f !important;
        line-height: 1.35;
    }
</style>
<div
    class="hrms-death-case-form w-full"
    x-data="{
        saving: false,
        collectDeferredUploads() {
            const root = this.$el;
            const uploads = [];
            root.querySelectorAll('input.js-lw-file-picker[data-lw-model]').forEach((input) => {
                const model = String(input.getAttribute('data-lw-model') || '');
                if (model !== 'deathCaseDocumentFile') {
                    return;
                }
                const file = input.files && input.files[0] ? input.files[0] : null;
                if (file) {
                    uploads.push({ model, file });
                }
            });
            return uploads;
        },
        uploadOne(model, file) {
            return new Promise((resolve, reject) => {
                if (! this.$wire || typeof this.$wire.upload !== 'function') {
                    reject(new Error('upload unavailable'));
                    return;
                }
                this.$wire.upload(
                    model,
                    file,
                    () => resolve(),
                    () => reject(new Error('upload failed')),
                    () => {}
                );
            });
        },
        async flushDeferredFiles() {
            const uploads = this.collectDeferredUploads();
            for (const item of uploads) {
                await this.uploadOne(item.model, item.file);
            }
        },
        async flushAndSave() {
            if (this.saving) return;
            this.saving = true;
            try {
                await this.flushDeferredFiles();
                if (this.$wire && typeof this.$wire.saveDeathCaseAction === 'function') {
                    await this.$wire.saveDeathCaseAction();
                }
            } catch (_) {
            } finally {
                this.saving = false;
            }
        },
    }"
>
<div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 mb-4" wire:key="death-case-form-{{ $epoch }}">
    <x-reusable-date-picker
        wireModel="deathCaseForm.dateOfDeath"
        label="Date of Death"
        :required="true"
        errorKey="deathCaseForm.dateOfDeath"
        placeholder="dd-mm-yyyy"
        maxDate="today"
        minDate=""
        :reactive="true"
        :colSpan="$twoCol"
    />
    <x-reusable-text-field
        wireModel="deathCaseForm.placeOfDeath"
        :label="__('Place of Death')"
        errorKey="deathCaseForm.placeOfDeath"
        :placeholder="__('City / hospital / location')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}" wire:key="death-cause-{{ $epoch }}-{{ (string) ($causeValue ?: 'empty') }}">
        <x-hrms.form-select-field
            wireModel="deathCaseForm.deathCauseId"
            :label="__('Cause of Death')"
            :required="true"
            errorKey="deathCaseForm.deathCauseId"
            colSpan=""
            :placeholder="__('Select Death Cause')"
            :options="$causeOptions"
            :reactive="true"
            :initialValue="filled($causeValue) ? $causeValue : null"
        />
    </div>
    <x-reusable-text-field
        wireModel="deathCaseForm.deathCertificateNo"
        :label="__('Death Certificate No.')"
        errorKey="deathCaseForm.deathCertificateNo"
        :placeholder="__('Certificate / registration number')"
        :colSpan="$twoCol"
    />
    <div class="{{ $twoCol }}">
        <label class="ti-form-label mb-2 block">{{ __('Date of Intimation') }}</label>
        <input
            type="text"
            wire:model="deathCaseForm.intimationDate"
            value="{{ $this->deathCaseForm['intimationDate'] ?? '' }}"
            class="form-control w-full hrms-flatpickr-date-input @error('deathCaseForm.intimationDate') border-danger @enderror"
            placeholder="dd-mm-yyyy"
            autocomplete="off"
            readonly
        />
        @error('deathCaseForm.intimationDate')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <div class="{{ $twoCol }}">
        @php
            $existingDocumentPath = filled($existingDocument) ? (string) $existingDocument : null;
            $isDeathDocCreate = blank($existingDocumentPath);
        @endphp

        <label class="ti-form-label mb-2 block">
            {{ $isDeathDocCreate ? __('Death Certificate / Supporting Document') : __('Replace document') }}
        </label>
        <div
            class="hrms-file-upload-field hrms-file-upload-field--compact w-full"
            wire:key="death-case-doc-file-{{ $epoch }}-{{ $existingDocumentPath ? substr(md5($existingDocumentPath), 0, 10) : 'new' }}"
            wire:ignore
        >
            <x-reusable-file-picker
                wireModel="deathCaseDocumentFile"
                :enableWireModel="false"
                :hideLabel="true"
                :compact="true"
                :savedPath="$existingDocumentPath"
                accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                :maxSizeBytes="5242880"
                :helpText="__('Accepted: .pdf, .jpg, .jpeg, .png | Maximum file size: 5 MB')"
                errorKey="deathCaseDocumentFile"
                colSpan=""
            />
        </div>
        @error('deathCaseDocumentFile')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-span-12">
        <label class="ti-form-label mb-2 block">{{ __('Remarks') }}</label>
        <textarea
            wire:model.blur="deathCaseForm.remarks"
            rows="3"
            class="form-control w-full @error('deathCaseForm.remarks') border-danger @enderror"
            placeholder="{{ __('Additional notes') }}"
        >{{ $this->deathCaseForm['remarks'] ?? '' }}</textarea>
        @error('deathCaseForm.remarks')
            <span class="text-danger text-sm mt-1 block font-medium">{{ $message }}</span>
        @enderror
    </div>
    <div class="col-span-12">
        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
            <input
                type="checkbox"
                wire:model.live="deathCaseForm.markDeceased"
                class="form-check-input h-4 w-4 shrink-0 rounded border-slate-400 text-primary focus:ring-primary/30"
            />
            <span>{{ __('Mark employee as deceased (set inactive)') }}</span>
        </label>
    </div>
</div>

@unless($suppressInlineSave ?? false)
    <div class="flex justify-end gap-2">
        @unless($inline ?? false)
            <button type="button" class="ti-btn ti-btn-outline-secondary btn-wave inline-flex items-center" wire:click="closeEmployeeActionModal"><i class="ri-close-line me-1"></i>{{ __('Cancel') }}</button>
        @endunless
        <button
            type="button"
            class="ti-btn ti-btn-primary !border-0 btn-wave inline-flex items-center justify-center hrms-lw-save-btn min-h-[2.25rem]"
            x-bind:disabled="saving"
            x-bind:class="{ 'is-saving': saving }"
            x-on:click.prevent="flushAndSave()"
        >
            <i class="ri-save-line me-1"></i>
            <span x-text="saving ? @js(__('Saving...')) : @js(__('Save record'))"></span>
        </button>
    </div>
@endunless
</div>
