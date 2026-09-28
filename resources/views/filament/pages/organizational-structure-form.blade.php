{{-- Organizational Structure create/edit form --}}
@php
    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $isSub = ($kind ?? '') === 'sub';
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
            </div>

            <form wire:submit.prevent="save" class="grid grid-cols-12 gap-6">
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

                                <x-hrms.form-select-field
                                    wireModel="form.status"
                                    label="{{ __('Status') }}"
                                    :required="true"
                                    errorKey="form.status"
                                    placeholder="{{ __('Select status') }}"
                                    :colSpan="$twoCol"
                                    :options="[
                                        'active' => __('Active'),
                                        'inactive' => __('Inactive'),
                                    ]"
                                />
                            </div>
                        </div>

                        <x-form-action-row
                            wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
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
</div>
