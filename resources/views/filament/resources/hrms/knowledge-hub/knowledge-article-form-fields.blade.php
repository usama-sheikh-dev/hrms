{{-- Knowledge article form — employee create field pattern (col-6 on desktop, textarea rows=3) --}}
@php
    use App\Support\HrmsKnowledgeHubCatalog;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $listUrl = $listUrl ?? \App\Filament\Resources\HrmsKnowledgeHub\HrmsKnowledgeHubResource::getUrl('index');
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $categoryOptions = HrmsKnowledgeHubCatalog::categoryOptions(
        isset($this->data['category']) ? (string) $this->data['category'] : null
    );
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Article details') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            <x-hrms.form-select-field
                wireModel="data.category"
                label="Category"
                :required="true"
                errorKey="data.category"
                placeholder="Select category"
                :colSpan="$twoCol"
                :options="$categoryOptions"
            />

            <x-reusable-text-field
                wireModel="data.title"
                label="Title"
                :required="true"
                errorKey="data.title"
                placeholder="e.g. Leave policy overview"
                :maxlength="255"
                :colSpan="$twoCol"
            />

            <x-hrms.form-textarea-field
                wireModel="data.summary"
                label="Summary"
                :rows="3"
                errorKey="data.summary"
                placeholder="Brief summary (optional)"
                :colSpan="$twoCol"
            />

            <x-hrms.form-textarea-field
                wireModel="data.body"
                label="Content"
                :required="true"
                :rows="3"
                errorKey="data.body"
                placeholder="Full article content"
                :colSpan="$twoCol"
            />

            <x-hrms.form-select-field
                wireModel="data.status"
                label="Status"
                :required="true"
                errorKey="data.status"
                placeholder="Select Status"
                :colSpan="$twoCol"
                :options="HrmsKnowledgeHubCatalog::statusOptions()"
            />

            <x-reusable-text-field
                wireModel="data.sortOrder"
                label="Sort order"
                type="number"
                :min="0"
                errorKey="data.sortOrder"
                placeholder="0"
                :colSpan="$twoCol"
            />

            @include('filament.resources.hrms.knowledge-hub.partials.knowledge-article-files')
        </div>
    </div>

    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
        show-when="getMissingFieldLabels().length > 0"
        labels-expr="getMissingFieldLabels().join(', ')"
    >
        <a href="{{ $listUrl }}"
           class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
            <i class="ri-close-line me-1"></i>Cancel
        </a>
        <button
            type="submit"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            wire:loading.attr="disabled"
            wire:target="{{ $wireSubmit }}"
            x-bind:disabled="!isFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
        >
            <span wire:loading.remove wire:target="{{ $wireSubmit }}" class="inline-flex items-center">
                <i class="ri-save-line me-1"></i>{{ $submitText }}
            </span>
            <span wire:loading wire:target="{{ $wireSubmit }}" class="inline-flex items-center">
                <i class="ri-loader-4-line animate-spin me-1"></i>{{ $submitLoadingText }}
            </span>
        </button>
    </x-form-action-row>
</div>
