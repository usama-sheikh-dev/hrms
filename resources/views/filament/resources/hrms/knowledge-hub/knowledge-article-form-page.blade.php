{{-- Shared knowledge article create/edit shell — matches employee create UX --}}
@php
    $pageMode = $pageMode ?? 'create';
    $isCreate = $pageMode === 'create';
    $listUrl = $listUrl ?? '#';
    $sectionLabel = $sectionLabel ?? __('Knowledge Hub');
    $crumbCurrent = $isCreate ? 'Create' : 'Edit';
    $formId = $isCreate ? 'hrms-knowledge-article-create-form' : 'hrms-knowledge-article-edit-form';
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'categoryId' => 'Category',
            'title' => 'Title',
            'body' => 'Content',
            'status' => 'Status',
        ];
    $formWireKey = $pageMode;
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-knowledge-article-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumbCurrent }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>Back
                    </a>
                </div>
            </div>

            @php
                $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
            @endphp
            @if (! empty($hrmsFormErrors))
                <div class="mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                    <p class="font-semibold mb-0">Please fix the following errors:</p>
                    <ul class="mt-2 list-inside list-disc text-sm mb-0">
                        @foreach ($hrmsFormErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-12 gap-x-6">
                <div class="col-span-12">
                    <form
                        id="{{ $formId }}"
                        wire:key="hrms-knowledge-article-{{ $pageMode }}-{{ $formWireKey }}"
                        wire:submit="{{ $wireSubmit }}"
                        novalidate
                        x-data="hrmsKnowledgeArticleForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        @include('filament.resources.hrms.knowledge-hub.knowledge-article-form-fields')
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsKnowledgeArticleForm = window.hrmsKnowledgeArticleForm || function hrmsKnowledgeArticleForm(formId, requiredFields) {
        formId = formId || 'hrms-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsKnowledgeArticleForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            datasetGuard: 'hrmsKnowledgeArticleFormBound',
            commitHookKey: '__hrmsKnowledgeArticleFormCommitHook',
            formIdsForCommit: ["hrms-knowledge-article-create-form","hrms-knowledge-article-edit-form"],
        });
    };
</script>
