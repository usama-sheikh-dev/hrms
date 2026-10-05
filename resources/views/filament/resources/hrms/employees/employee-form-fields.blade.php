@php
    use App\Filament\Resources\HrmsEmployees\Pages\CreateHrmsEmployee;

    $createTab = $this->createTab ?? CreateHrmsEmployee::CREATE_TAB_PERSONAL;
    $isPersonalTab = $createTab === CreateHrmsEmployee::CREATE_TAB_PERSONAL;
    $isEmploymentTab = $createTab === CreateHrmsEmployee::CREATE_TAB_EMPLOYMENT;
    $typeId = $this->data['employeeTypeId'] ?? null;
@endphp

{{--
  Both panels stay in the DOM (hidden when inactive) so Livewire/Alpine keep field
  bindings and the create "Missing:" footer can see personal + employment fields.
--}}

{{-- Personal information --}}
<div
    class="box relative {{ $isPersonalTab ? '' : 'hidden' }}"
    @unless($isPersonalTab) aria-hidden="true" @endunless
>
    <div class="box-header">
        <div class="box-title">{{ __('Personal information') }}</div>
    </div>
    <div class="box-body">
        @include('filament.resources.hrms.employees.partials.personal-information-fields')
        @include('filament.resources.hrms.employees.partials.family-members-personal-section')
    </div>

    <x-form-action-row
        wrapper-class="box-footer flex flex-col items-end gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0"
        show-when="getMissingPersonalFieldLabels().length > 0"
        labels-expr="getMissingPersonalFieldLabels().join(', ')"
    >
        <button
            type="button"
            class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
            wire:click="goToEmploymentTab"
            wire:loading.attr="disabled"
            wire:target="goToEmploymentTab,setActiveCreateTab"
            x-bind:disabled="!isPersonalFormValid"
            x-bind:class="{ 'pointer-events-none opacity-60': !isPersonalFormValid }"
        >
            <span class="inline-flex items-center">
                {{ __('Next') }}
                <i class="ri-arrow-right-line ms-1"></i>
            </span>
        </button>
    </x-form-action-row>
</div>

{{-- Employment Detail --}}
<div
    class="box relative {{ $isEmploymentTab ? '' : 'hidden' }}"
    @unless($isEmploymentTab) aria-hidden="true" @endunless
>
    <div class="box-header">
        <div class="box-title">{{ __('Employment Detail') }}</div>
    </div>
    <div class="box-body" wire:key="create-employment-detail-{{ $typeId ?? 'none' }}">
        @include('filament.resources.hrms.employees.partials.employment-detail-fields')
    </div>

    <div class="box-footer flex flex-col gap-2 border-t border-defaultborder dark:border-white/10 pt-4 w-full min-w-0">
        <template x-if="getMissingFieldLabels().length > 0 && String(getMissingFieldLabels().join(', ') ?? '').trim().length > 0">
            <div class="self-stretch w-full min-w-0 max-w-full text-xs text-textmuted dark:text-white/50 text-end leading-relaxed whitespace-normal break-words [overflow-wrap:anywhere]">
                <span class="font-medium">Missing:</span>
                <span x-text="getMissingFieldLabels().join(', ')"></span>
            </div>
        </template>
        <div class="flex w-full min-w-0 max-w-full flex-wrap items-center justify-between gap-2 self-stretch">
            <button
                type="button"
                class="ti-btn ti-btn-outline-primary btn-wave waves-effect waves-light inline-flex items-center"
                wire:click="goToPersonalTab"
                wire:loading.attr="disabled"
                wire:target="goToPersonalTab,setActiveCreateTab,create"
            >
                <i class="ri-arrow-left-line me-1"></i>{{ __('Back') }}
            </button>
            <button
                type="submit"
                class="ti-btn ti-btn-primary btn-wave inline-flex items-center justify-center min-h-[2.25rem]"
                wire:loading.attr="disabled"
                wire:target="create"
                x-bind:disabled="!isFormValid"
                x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid }"
            >
                <span wire:loading.remove wire:target="create" class="inline-flex items-center">
                    <i class="ri-save-line me-1"></i>{{ __('Save') }}
                </span>
                <span wire:loading wire:target="create" class="inline-flex items-center">
                    {{ __('Saving...') }}
                </span>
            </button>
        </div>
    </div>
</div>
