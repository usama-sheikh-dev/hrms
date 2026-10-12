{{-- Shared sanctioned strength create/edit shell --}}
@php
    $pageMode = $pageMode ?? 'create';
    $isCreate = $pageMode === 'create';
    $hubUrl = $hubUrl ?? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::getUrl('index');
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? $hubUrl);
    $sectionLabel = $sectionLabel ?? __('Sanctioned Strengths');
    $typeLabel = $typeLabel ?? null;
    $crumbCurrent = $isCreate ? 'Create' : 'Edit';
    $formId = $isCreate ? 'hrms-ss-create-form' : 'hrms-ss-edit-form';
    $wireSubmit = $isCreate ? 'create' : 'save';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'designationId' => 'Designation',
            'sanctioned' => 'Sanctioned',
            'status' => 'Status',
        ];
    $formWireKey = $pageMode.'-'.($this->data['projectId'] ?? 'np');
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-sanctioned-strength-form'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-1">
                            <li class="breadcrumb-item"><a href="{{ route('filament.admin.pages.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $hubUrl }}">{{ $sectionLabel }}</a></li>
                            @if (filled($typeLabel))
                                <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ $typeLabel }}</a></li>
                            @endif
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
                        wire:key="hrms-ss-{{ $pageMode }}-{{ $formWireKey }}"
                        wire:submit="{{ $wireSubmit }}"
                        novalidate
                        x-data="hrmsSanctionedStrengthForm(@js($formId), @js($requiredFields))"
                        x-init="init()"
                    >
                        @include('filament.resources.hrms.sanctioned-strengths.sanctioned-strength-form-fields')
                    </form>
                </div>
            </div>
        </div>
    </div>

    @include('filament.resources.hrms.partials.livewire-page-tail')
</div>

<script>
    window.hrmsSanctionedStrengthForm = function hrmsSanctionedStrengthForm(formId, requiredFields) {
        formId = formId || 'hrms-ss-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsSanctionedStrengthForm');
            return { isFormValid: false, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        function isEmptyValue(value) {
            return (
                value === null ||
                typeof value === 'undefined' ||
                value === false ||
                value === '' ||
                (typeof value === 'string' && value.trim() === '')
            );
        }

        function readAllocationRows(wire) {
            if (!wire) {
                return {};
            }

            var raw = null;
            try {
                if (typeof wire.get === 'function') {
                    raw = wire.get('allocationRows');
                }
            } catch (_e) {
                raw = null;
            }

            if (raw == null) {
                try {
                    raw = wire.allocationRows;
                } catch (_e2) {
                    raw = {};
                }
            }

            if (!raw || typeof raw !== 'object') {
                return {};
            }

            try {
                return JSON.parse(JSON.stringify(raw));
            } catch (_e3) {
                return raw;
            }
        }

        function readSanctioned(wire) {
            if (!wire) {
                return 0;
            }
            try {
                if (typeof wire.get === 'function') {
                    var data = wire.get('data') || {};
                    return Math.max(0, parseInt(data.sanctioned, 10) || 0);
                }
            } catch (_e) {
                /* fall through */
            }
            try {
                return Math.max(0, parseInt((wire.data && wire.data.sanctioned) || 0, 10) || 0);
            } catch (_e2) {
                return 0;
            }
        }

        function allocationChecks(wire) {
            var checks = [];
            var rows = readAllocationRows(wire);
            var uids = Object.keys(rows || {});
            var sanctioned = readSanctioned(wire);
            var allocated = 0;

            if (uids.length === 0) {
                checks.push({
                    key: 'allocationTotal',
                    label: 'Seat distribution',
                    value: '',
                });
                return checks;
            }

            uids.forEach(function (uid, index) {
                var row = rows[uid] || {};
                var n = index + 1;
                var scope = row.officeScope ?? '';
                var seatsRaw = row.seats ?? '';
                var branch = row.branchParentId ?? '';
                var seatsNum = parseInt(seatsRaw, 10);
                var seatsOk = seatsRaw !== '' && seatsRaw !== null && !isNaN(seatsNum) && seatsNum >= 1;

                if (seatsOk) {
                    allocated += seatsNum;
                }

                checks.push({
                    key: 'allocationRows.' + uid + '.officeScope',
                    label: 'Office type (Allocation #' + n + ')',
                    value: scope,
                });

                if (String(scope) === 'regional_office' || String(scope) === 'sub_office' || String(scope) === 'regional_and_sub') {
                    var branchLabel = String(scope) === 'regional_office'
                        ? 'Regional Office'
                        : String(scope) === 'sub_office'
                            ? 'Sub Office'
                            : 'Regional / Sub Office';
                    checks.push({
                        key: 'allocationRows.' + uid + '.branchParentId',
                        label: branchLabel + ' (Allocation #' + n + ')',
                        value: branch,
                    });
                }

                checks.push({
                    key: 'allocationRows.' + uid + '.seats',
                    label: 'Seat allocation (Allocation #' + n + ')',
                    value: seatsOk ? String(seatsNum) : '',
                });
            });

            if (allocated > sanctioned) {
                checks.push({
                    key: 'allocationTotal',
                    label: 'Seat distribution total',
                    value: '',
                });
            }

            return checks;
        }

        function isAllocationLabel(label) {
            return label === 'Seat distribution'
                || label === 'Seat distribution total'
                || String(label).indexOf('Allocation #') !== -1;
        }

        function isAllocationErrorKey(key) {
            return key === 'allocationTotal' || String(key).indexOf('allocationRows.') === 0;
        }

        var formApi = window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            datasetGuard: 'hrmsSanctionedStrengthFormBound',
            commitHookKey: '__hrmsSanctionedStrengthFormCommitHook',
            formIdsForCommit: ['hrms-ss-create-form', 'hrms-ss-edit-form'],
        });

        // Stay disabled until required SS + allocation fields are complete.
        formApi.isFormValid = false;

        var baseValidateAll = formApi.validateAll.bind(formApi);
        formApi.validateAll = function (markAllTouched) {
            baseValidateAll(markAllTouched);

            var next = Object.assign({}, this.errors || {});
            Object.keys(next).forEach(function (key) {
                if (isAllocationErrorKey(key)) {
                    delete next[key];
                }
            });

            var missing = (this.missingFieldLabels || []).filter(function (label) {
                return !isAllocationLabel(label);
            });

            var extras = allocationChecks(this.$wire || null);
            extras.forEach(function (item) {
                if (!item || !item.key || !item.label) {
                    return;
                }
                if (markAllTouched && this.touchedFields && typeof this.touchedFields.add === 'function') {
                    this.touchedFields.add(item.key);
                }
                if (isEmptyValue(item.value)) {
                    next[item.key] = item.label + ' is required.';
                    if (missing.indexOf(item.label) === -1) {
                        missing.push(item.label);
                    }
                }
            }.bind(this));

            this.errors = next;
            this.missingFieldLabels = missing;
            this.isFormValid = Object.keys(next).length === 0;

            return this.isFormValid;
        };

        var baseInit = formApi.init.bind(formApi);
        formApi.init = function () {
            baseInit();

            // Re-check after Livewire hydrates nested allocationRows.
            var self = this;
            var revalidate = function () {
                self.validateAll(!!self.submitAttempted);
            };

            this.$nextTick(function () {
                revalidate();
                setTimeout(revalidate, 100);
                setTimeout(revalidate, 400);
            });

            if (this.$wire && typeof this.$wire.$watch === 'function') {
                this.$wire.$watch('allocationRows', revalidate);
                this.$wire.$watch('data', revalidate);
            }
        };

        return formApi;
    };
</script>
