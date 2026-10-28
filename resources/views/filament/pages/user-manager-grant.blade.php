{{-- Settings → Portal Access Manager → Grant Access (Office Structure create form pattern) --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $formId = 'hrms-portal-access-manager-grant-form';
    $requiredFields = method_exists($this, 'getRequiredFormFieldsForMissing')
        ? $this->getRequiredFormFieldsForMissing()
        : [
            'roleCode' => __('Role'),
            'loginId' => __('User'),
        ];
@endphp

<div @class(array_merge(['fi-hrms-shell', 'hrms-ui-ref', 'hrms-portal-access-manager-grant'], $this->getPageClasses()))>
    <div class="main-content app-content">
        <div class="container-fluid">
            <div class="flex items-center justify-between page-header-breadcrumb flex-wrap gap-2 mb-2">
                <div>
                    <nav>
                        <ol class="breadcrumb mb-0">
                            <li class="breadcrumb-item"><a href="{{ $dashboardUrl }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ $listUrl }}">{{ __('Portal Access Manager') }}</a></li>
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
                x-data="hrmsPortalAccessManagerGrantForm(@js($formId), @js($requiredFields))"
                x-init="init()"
                class="grid grid-cols-12 gap-6"
            >
                <div class="col-span-12">
                    <div class="box">
                        <div class="box-header">
                            <div class="box-title">{{ $boxTitle }}</div>
                        </div>
                        <div class="box-body">
                            @php
                                $roleSelected = filled($this->form['roleCode'] ?? null);
                            @endphp
                            <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                                <div class="{{ $twoCol }}">
                                    <x-reusable-dropdown
                                        :options="$roleOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="form.roleCode"
                                        label="{{ __('Role') }}"
                                        placeholder="{{ __('Select Role') }}"
                                        searchPlaceholder="{{ __('Search roles...') }}"
                                        :required="true"
                                        :reactive="true"
                                        :initialValue="$roleSelected ? $this->form['roleCode'] : null"
                                        errorKey="form.roleCode"
                                        colSpan=""
                                    />
                                    <x-hrms.field-loading-overlay wireTarget="form.roleCode" />
                                    @error('form.roleCode')
                                        <div class="text-danger text-xs mt-1">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div
                                    class="{{ $twoCol }}"
                                    wire:key="portal-access-grant-users-{{ $this->form['roleCode'] ?: 'none' }}"
                                    wire:loading.delay.none.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                                    wire:target="form.roleCode"
                                >
                                    <x-reusable-dropdown
                                        :options="$userOptions"
                                        valueField="id"
                                        displayField="name"
                                        wireModel="form.loginId"
                                        label="{{ __('User') }}"
                                        :placeholder="$roleSelected ? __('Select User') : __('Select Role first')"
                                        searchPlaceholder="{{ __('Search users...') }}"
                                        :required="true"
                                        :reactive="true"
                                        :disabled="! $roleSelected"
                                        :initialValue="filled($this->form['loginId'] ?? null) ? $this->form['loginId'] : null"
                                        errorKey="form.loginId"
                                        colSpan=""
                                    />
                                    @error('form.loginId')
                                        <div class="text-danger text-xs mt-1">{{ $message }}</div>
                                    @enderror
                                    @if (! $roleSelected)
                                        <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                                            <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                                            {{ __('Select a role first.') }}
                                        </p>
                                    @elseif ($userOptions === [])
                                        <p class="text-xs text-muted mt-2 mb-0">
                                            {{ __('No eligible users. Users need an OPS role (Admin / Director / AD-I / AD-II), or all such users already have this portal grant.') }}
                                        </p>
                                    @endif
                                </div>

                                <x-hrms.form-textarea-field
                                    wireModel="form.reason"
                                    label="{{ __('Reason') }}"
                                    :required="false"
                                    errorKey="form.reason"
                                    placeholder="{{ __('Optional reason for granting portal access...') }}"
                                    :rows="3"
                                    :colSpan="$fullCol"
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
                                    <i class="ri-save-line me-1"></i>{{ __('Save') }}
                                </span>
                                <span wire:loading wire:target="save" class="inline-flex items-center">
                                    <i class="ri-loader-4-line animate-spin me-1"></i>{{ __('Saving...') }}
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
    window.hrmsPortalAccessManagerGrantForm = window.hrmsPortalAccessManagerGrantForm || function hrmsPortalAccessManagerGrantForm(formId, requiredFields) {
        formId = formId || 'hrms-portal-access-manager-grant-form';
        requiredFields = requiredFields || {};

        if (typeof window.createHrmsTouchForm !== 'function') {
            console.warn('createHrmsTouchForm is not loaded; touch validation disabled for hrmsPortalAccessManagerGrantForm');
            return { isFormValid: true, missingFieldLabels: [], getMissingFieldLabels() { return []; }, init() {} };
        }

        return window.createHrmsTouchForm({
            formId: formId,
            requiredFields: requiredFields,
            wireDataKey: 'form',
            datasetGuard: 'hrmsPortalAccessManagerGrantFormBound',
            commitHookKey: '__hrmsPortalAccessManagerGrantFormCommitHook',
            formIdsForCommit: ['hrms-portal-access-manager-grant-form'],
        });
    };
</script>
