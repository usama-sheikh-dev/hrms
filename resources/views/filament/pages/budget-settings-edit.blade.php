{{-- Budget settings edit — same shell as create --}}
@php
    $listUrl = $listUrl ?? \App\Filament\Pages\HrmsBudgetSettings::getUrl();
    $sectionLabel = $sectionLabel ?? __('Budget Settings');
    $boxTitle = $boxTitle ?? __('Edit budget');
    $formId = 'hrms-budget-settings-edit-form';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'category' => 'Type',
            'amount' => 'Amount',
            'dateFrom' => 'Date from',
        ];
    $formWireKey = 'edit-'.($this->budgetId ?? '0');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-budget-settings-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $sectionLabel }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Edit</li>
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
                        wire:key="hrms-budget-settings-edit-{{ $formWireKey }}"
                        wire:submit.prevent="saveBudget"
                        novalidate
                        x-data="hrmsBudgetSettingsCreateForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        @include('filament.pages.partials.budget-settings-form-fields', [
                            'boxTitle' => $boxTitle,
                            'submitLabel' => $submitLabel ?? __('Save changes'),
                            'listUrl' => $listUrl,
                        ])
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
    <x-hrms.flatpickr-date-init />
</div>

<script>
    window.hrmsBudgetSettingsCreateForm = window.hrmsBudgetSettingsCreateForm || function hrmsBudgetSettingsCreateForm(formId, requiredFields) {
        formId = formId || 'hrms-budget-settings-edit-form';
        requiredFields = requiredFields || {};

        return {
            isFormValid: true,
            missingFieldLabels: [],
            _debounce: null,

            getMissingFieldLabels() {
                return this.missingFieldLabels || [];
            },

            collectSnapshot() {
                if (!this.$wire || !this.$wire.form) {
                    return {};
                }

                return { ...this.$wire.form };
            },

            validateAll() {
                const data = this.collectSnapshot();
                const missing = [];

                Object.keys(requiredFields).forEach((key) => {
                    const value = data[key];
                    const empty = value === null
                        || typeof value === 'undefined'
                        || (typeof value === 'string' && value.trim() === '')
                        || value === '';

                    if (empty) {
                        missing.push(requiredFields[key]);
                    }
                });

                this.missingFieldLabels = missing;
                this.isFormValid = missing.length === 0;

                return this.isFormValid;
            },

            validateAllDebounced() {
                if (this._debounce) {
                    clearTimeout(this._debounce);
                }
                this._debounce = setTimeout(() => this.validateAll(), 150);
            },

            init() {
                const form = document.getElementById(formId);
                if (!form || form.dataset.hrmsBudgetSettingsCreateFormBound === '1') {
                    return;
                }
                form.dataset.hrmsBudgetSettingsCreateFormBound = '1';

                const onInteract = () => this.validateAllDebounced();
                form.addEventListener('input', onInteract, true);
                form.addEventListener('change', onInteract, true);
                form.addEventListener('blur', () => this.validateAll(), true);
                form.addEventListener('hrms-flatpickr-change', () => {
                    this.$nextTick(() => this.validateAll());
                    setTimeout(() => this.validateAll(), 50);
                }, true);

                this.$nextTick(() => {
                    this.validateAll();
                    setTimeout(() => this.validateAll(), 200);
                    setTimeout(() => this.validateAll(), 700);
                });
            },
        };
    };
</script>
