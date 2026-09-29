{{-- Shared org-unit create/edit shell — registration_sys fee-rules layout + Missing: action row --}}
@php
    use App\Support\HrmsOfficeScope;
    use App\Support\HrmsOrganogram;

    $pageMode = $pageMode ?? 'edit';
    $isCreate = $pageMode === 'create';
    $listUrl = $listUrl ?? '#';
    $boxTitle = $boxTitle ?? ($isCreate ? __('Create') : __('Edit'));
    $sectionLabel = $sectionLabel ?? __('Organogram');
    $crumbCurrent = $isCreate ? 'Create' : 'Edit';
    $formId = $isCreate ? 'hrms-org-unit-create-form' : 'hrms-org-unit-edit-form';
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'name' => 'Name',
            'code' => 'Code',
            'status' => 'Status',
        ];

    // Wings / Directors / DD / AD: Alpine adds Regional/Sub parent only when Office type = Regional & Sub Office.
    $isWingLevel = ($this->orgLevel ?? null) === HrmsOrganogram::LEVEL_WING;
    $resolvedLevel = $this->orgLevel ?? (method_exists($this, 'getRecord') ? $this->getRecord()?->level : null);
    $isSectionLevel = $resolvedLevel === HrmsOrganogram::LEVEL_SECTION;
    $isDeputyDirectorLevel = $resolvedLevel === HrmsOrganogram::LEVEL_SUB_SECTION_1;
    $isAssistantDirectorLevel = $resolvedLevel === HrmsOrganogram::LEVEL_SUB_SECTION_2;
    $usesWingStyleOfficeType = $isWingLevel || $isSectionLevel || $isDeputyDirectorLevel || $isAssistantDirectorLevel;
    $baseRequiredFields = $requiredFields;
    if ($usesWingStyleOfficeType) {
        unset(
            $baseRequiredFields['parentId'],
            $baseRequiredFields['branchParentId'],
            $baseRequiredFields['cascadeWingId'],
            $baseRequiredFields['cascadeSectionId'],
        );
    }

    $validationMeta = [
        'isWingLevel' => $isWingLevel,
        'isSectionLevel' => $isSectionLevel,
        'isDeputyDirectorLevel' => $isDeputyDirectorLevel,
        'isAssistantDirectorLevel' => $isAssistantDirectorLevel,
        'isWingStyleOfficeType' => $usesWingStyleOfficeType,
        'regionalAndSubValue' => HrmsOfficeScope::REGIONAL_AND_SUB,
        'regionalParentLabel' => __('Regional / Sub Office'),
        'wingParentLabel' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_WING] ?? 'Wing',
        'directorParentLabel' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SECTION] ?? 'Director',
        'deputyDirectorParentLabel' => HrmsOrganogram::LEVEL_SINGULAR_LABELS[HrmsOrganogram::LEVEL_SUB_SECTION_1] ?? 'Deputy Director',
    ];
@endphp

<div>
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
                        wire:submit="{{ $wireSubmit }}"
                        novalidate
                        x-data="hrmsOrgUnitForm(@js($formId), @js($baseRequiredFields), @js($validationMeta))"
                        x-init="init()"
                    >
                        <div class="box">
                            <div class="box-header">
                                <div class="box-title">{{ $boxTitle }}</div>
                            </div>
                            <div class="box-body">
                                @include('filament.resources.hrms.orgunits.org-unit-form-fields')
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
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsOrgUnitForm = window.hrmsOrgUnitForm || function hrmsOrgUnitForm(formId, baseRequiredFields, validationMeta) {
        formId = formId || 'hrms-org-unit-form';
        baseRequiredFields = baseRequiredFields || {};
        validationMeta = validationMeta || {};

        return {
            isFormValid: true,
            missingFieldLabels: [],
            baseRequiredFields: { ...baseRequiredFields },
            validationMeta: { ...validationMeta },
            _debounce: null,

            getMissingFieldLabels() {
                return this.missingFieldLabels || [];
            },

            collectSnapshot() {
                if (!this.$wire || !this.$wire.data) {
                    return {};
                }

                return { ...this.$wire.data };
            },

            /**
             * Build required fields for the current form state.
             * When Office type = Regional & Sub Office, branch/parent becomes required.
             */
            resolveRequiredFields(data) {
                const fields = { ...this.baseRequiredFields };
                const meta = this.validationMeta || {};

                if (meta.isWingStyleOfficeType || meta.isWingLevel) {
                    const scope = String(data.officeScope ?? '');
                    const isRegionalAndSub = scope === String(meta.regionalAndSubValue || 'regional_and_sub');

                    if (meta.isSectionLevel) {
                        if (isRegionalAndSub) {
                            fields.branchParentId = meta.regionalParentLabel || 'Regional / Sub Office';
                        }
                        fields.parentId = meta.wingParentLabel || 'Wing';
                    } else if (meta.isDeputyDirectorLevel) {
                        if (isRegionalAndSub) {
                            fields.branchParentId = meta.regionalParentLabel || 'Regional / Sub Office';
                        }
                        fields.cascadeWingId = meta.wingParentLabel || 'Wing';
                        fields.parentId = meta.directorParentLabel || 'Director';
                    } else if (meta.isAssistantDirectorLevel) {
                        if (isRegionalAndSub) {
                            fields.branchParentId = meta.regionalParentLabel || 'Regional / Sub Office';
                        }
                        fields.cascadeWingId = meta.wingParentLabel || 'Wing';
                        fields.cascadeSectionId = meta.directorParentLabel || 'Director';
                        fields.parentId = meta.deputyDirectorParentLabel || 'Deputy Director';
                    } else if (isRegionalAndSub) {
                        fields.parentId = meta.regionalParentLabel || 'Regional / Sub Office';
                    }
                }

                return fields;
            },

            validateAll() {
                const data = this.collectSnapshot();
                const requiredFields = this.resolveRequiredFields(data);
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
                if (!form) {
                    return;
                }

                // Bind listeners once; always re-run validate after Livewire/Alpine remount.
                if (form.dataset.hrmsOrgUnitFormBound !== '1') {
                    form.dataset.hrmsOrgUnitFormBound = '1';

                    const onInteract = () => this.validateAllDebounced();
                    form.addEventListener('input', onInteract, true);
                    form.addEventListener('change', onInteract, true);
                    form.addEventListener('blur', () => this.validateAll(), true);
                }

                this.$nextTick(() => {
                    this.validateAll();
                    setTimeout(() => this.validateAll(), 200);
                    setTimeout(() => this.validateAll(), 700);
                });

                if (typeof Livewire !== 'undefined' && typeof Livewire.hook === 'function' && !window.__hrmsOrgUnitFormCommitHook) {
                    window.__hrmsOrgUnitFormCommitHook = true;
                    Livewire.hook('commit', (payload) => {
                        const succeed = payload && typeof payload.succeed === 'function' ? payload.succeed : null;
                        if (!succeed) {
                            return;
                        }
                        succeed(() => {
                            requestAnimationFrame(() => {
                                ['hrms-org-unit-create-form', 'hrms-org-unit-edit-form'].forEach((id) => {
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
