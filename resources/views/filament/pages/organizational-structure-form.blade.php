{{-- Organizational Structure create/edit form — Missing: action row (budget / org-unit pattern) --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isSub = ($kind ?? '') === 'sub';
    $isCreate = (bool) ($isCreate ?? true);
    $formId = $isSub
        ? ($isCreate ? 'hrms-org-structure-sub-create-form' : 'hrms-org-structure-sub-edit-form')
        : ($isCreate ? 'hrms-org-structure-regional-create-form' : 'hrms-org-structure-regional-edit-form');
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : array_filter([
            'regionalOfficeId' => $isSub ? __('Regional Office') : null,
            'name' => __('Name'),
            'status' => __('Status'),
        ]);
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-organizational-structure-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ __('Organizational Structure') }}</a></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ $breadcrumbLabel }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="btn-list flex gap-2">
                    <a href="{{ $listUrl }}"
                       class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                        <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
                    </a>
                </div>
            </div>

            @php
                $hrmsFormErrors = method_exists($this, 'getErrorBag') ? $this->getErrorBag()->all() : [];
            @endphp
            @if (! empty($hrmsFormErrors))
                <div class="mb-4 rounded-lg border border-danger/20 bg-danger/5 px-4 py-3 text-danger" role="alert">
                    <p class="font-semibold mb-0">{{ __('Please fix the following errors:') }}</p>
                    <ul class="mt-2 list-inside list-disc text-sm mb-0">
                        @foreach ($hrmsFormErrors as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                id="{{ $formId }}"
                wire:submit.prevent="save"
                novalidate
                x-data="hrmsOrgStructureForm(@js($formId), @js($requiredFields))"
                x-init="init()"
                class="grid grid-cols-12 gap-6"
            >
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ $boxTitle }}</div>
                        </div>
                        <div class="box-body">
                            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                                @if ($isSub)
                                    <div class="{{ $twoCol }}">
                                        <x-reusable-dropdown
                                            :options="$regionalOfficeOptions"
                                            valueField="id"
                                            displayField="name"
                                            wireModel="form.regionalOfficeId"
                                            label="{{ __('Regional Office') }}"
                                            placeholder="{{ __('Select Regional Office') }}"
                                            searchPlaceholder="{{ __('Search...') }}"
                                            :required="true"
                                            :reactive="true"
                                            colSpan=""
                                        />
                                        @error('form.regionalOfficeId')
                                            <div class="text-danger text-xs mt-1">{{ $message }}</div>
                                        @enderror
                                    </div>
                                @endif

                                <x-reusable-text-field
                                    wireModel="form.name"
                                    label="{{ __('Name') }}"
                                    :required="true"
                                    errorKey="form.name"
                                    placeholder="{{ __('Enter name') }}"
                                    :maxlength="150"
                                    :colSpan="$twoCol"
                                />

                                <x-reusable-dropdown
                                    wireModel="form.status"
                                    label="{{ __('Status') }}"
                                    :required="true"
                                    errorKey="form.status"
                                    placeholder="{{ __('Select status') }}"
                                    searchPlaceholder="{{ __('Search...') }}"
                                    :colSpan="$twoCol"
                                    :options="[
                                        ['id' => 'active', 'name' => __('Active')],
                                        ['id' => 'inactive', 'name' => __('Inactive')],
                                    ]"
                                />
                            </div>
                        </div>

                        <x-form-action-row
                            wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
                            show-when="getMissingFieldLabels().length > 0"
                            labels-expr="getMissingFieldLabels().join(', ')"
                        >
                            <a href="{{ $listUrl }}"
                               class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light">
                                <i class="ri-close-line me-1"></i>{{ __('Cancel') }}
                            </a>
                            <button
                                type="submit"
                                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
                                wire:loading.attr="disabled"
                                wire:target="save"
                                x-bind:disabled="!isFormValid"
                                x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
                            >
                                <span wire:loading.remove wire:target="save" class="inline-flex items-center">
                                    <i class="ri-save-line me-1"></i>{{ $isCreate ? __('Save') : __('Update') }}
                                </span>
                                <span wire:loading wire:target="save" class="inline-flex items-center">
                                    <i class="ri-loader-4-line animate-spin me-1"></i>{{ $isCreate ? __('Saving...') : __('Updating...') }}
                                </span>
                            </button>
                        </x-form-action-row>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsOrgStructureForm = window.hrmsOrgStructureForm || function hrmsOrgStructureForm(formId, requiredFields) {
        formId = formId || 'hrms-org-structure-form';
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
                if (!form || form.dataset.hrmsOrgStructureFormBound === '1') {
                    return;
                }
                form.dataset.hrmsOrgStructureFormBound = '1';

                const onInteract = () => this.validateAllDebounced();
                form.addEventListener('input', onInteract, true);
                form.addEventListener('change', onInteract, true);
                form.addEventListener('blur', () => this.validateAll(), true);

                this.$nextTick(() => {
                    this.validateAll();
                    setTimeout(() => this.validateAll(), 200);
                    setTimeout(() => this.validateAll(), 700);
                });

                if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function' && !window.__hrmsOrgStructureFormCommitHook) {
                    window.__hrmsOrgStructureFormCommitHook = true;
                    Livewire.hook('commit', (payload) => {
                        const succeed = payload && typeof payload.succeed === 'function' ? payload.succeed : null;
                        if (!succeed) {
                            return;
                        }
                        succeed(() => {
                            requestAnimationFrame(() => {
                                [
                                    'hrms-org-structure-regional-create-form',
                                    'hrms-org-structure-regional-edit-form',
                                    'hrms-org-structure-sub-create-form',
                                    'hrms-org-structure-sub-edit-form',
                                ].forEach((id) => {
                                    const el = document.getElementById(id);
                                    if (!el) {
                                        return;
                                    }
                                    let data = null;
                                    try {
                                        if (window.Alpine && typeof window.Alpine.$data === 'function') {
                                            data = window.Alpine.$data(el);
                                        }
                                    } catch (_) {}
                                    if (!data && el._x_dataStack && el._x_dataStack[0]) {
                                        data = el._x_dataStack[0];
                                    }
                                    if (data && typeof data.validateAll === 'function') {
                                        data.validateAll();
                                    }
                                });
                            });
                        });
                    });
                }
            },
        };
    };
</script>
