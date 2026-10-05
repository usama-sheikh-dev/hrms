@php
    use App\Models\HrmsEmployeeFamilyMember;

    $genderOptions = HrmsEmployeeFamilyMember::genderOptions();
    $relationshipOptions = HrmsEmployeeFamilyMember::relationshipOptions();
    $initialRows = $this->familyMemberRows ?? [];
@endphp

{{--
  Alpine-owned Family Tree: Add/Remove are instant (no Livewire remorph / network).
  Rows are $wire.entangle()'d so Save Personal information receives the latest values.
  Editor factory is loaded from family-members-editor-script (page shell), not here —
  Livewire morph does not execute scripts injected into accordion bodies.
--}}
<div
    class="hrms-family-members-field w-full relative z-10"
    wire:ignore
    wire:key="hrms-family-members-alpine-v3"
    x-data="(function () {
        const factory = window.hrmsFamilyMembersEditor;
        if (typeof factory !== 'function') {
            console.error('hrmsFamilyMembersEditor is not loaded');
            return { rows: @js($initialRows), rowKeys: [], adding: false, removingKey: null, init() {}, addRow() {}, confirmRemove() {} };
        }
        const base = factory({
            genderOptions: @js($genderOptions),
            relationshipOptions: @js($relationshipOptions),
            confirmTitle: @js(__('Remove family member')),
            confirmMessage: @js(__('Are you sure you want to remove this family member?')),
            confirmAccept: @js(__('Remove')),
            confirmCancel: @js(__('Cancel')),
            fallbackRows: @js($initialRows),
        });
        try {
            base.rows = $wire.entangle('familyMemberRows');
        } catch (e) {
            base.rows = @js($initialRows);
        }
        return base;
    })()"
    x-init="init()"
>
    <template x-if="rowKeys.length === 0">
        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50/80 px-4 py-6 text-center">
            <p class="text-sm text-textmuted mb-0">{{ __('No family members added yet.') }}</p>
        </div>
    </template>

    <div class="space-y-4" x-show="rowKeys.length > 0" x-cloak>
        <template x-for="key in rowKeys" :key="key">
            <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
                    <div class="min-w-0">
                        <label class="ti-form-label text-xs mb-1 block">{{ __('Name') }} <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            class="form-control w-full text-sm"
                            placeholder="{{ __('Full name') }}"
                            x-model="rows[key].name"
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="ti-form-label text-xs mb-1 block">{{ __('Date of Birth') }}</label>
                        <input
                            type="text"
                            class="form-control w-full text-sm hrms-flatpickr-date-input"
                            placeholder="dd-mm-yyyy"
                            readonly
                            autocomplete="off"
                            data-max-date="today"
                            x-model="rows[key].dateOfBirth"
                            @hrms-flatpickr-change="rows[key].dateOfBirth = ($event.detail && $event.detail.dateStr) ? $event.detail.dateStr : $event.target.value"
                        />
                    </div>
                    <div class="min-w-0">
                        <label class="ti-form-label text-xs mb-1 block">{{ __('Gender') }}</label>
                        <select class="form-control w-full text-sm" x-model="rows[key].gender">
                            <option value="">{{ __('Select gender') }}</option>
                            @foreach($genderOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label class="ti-form-label text-xs mb-1 block">{{ __('Relationship') }} <span class="text-danger">*</span></label>
                        <select class="form-control w-full text-sm" x-model="rows[key].relationship">
                            <option value="">{{ __('Select relationship') }}</option>
                            @foreach($relationshipOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end mt-3 pt-3 border-t border-slate-100 relative z-30">
                    <button
                        type="button"
                        class="ti-btn ti-btn-sm ti-btn-soft-danger hrms-family-action-btn"
                        @click.prevent="confirmRemove(key)"
                        :disabled="removingKey === key || adding"
                        :class="{ 'opacity-70 cursor-wait': removingKey === key }"
                    >
                        <span x-show="removingKey !== key" class="inline-flex items-center">
                            <i class="ri-delete-bin-line me-1" aria-hidden="true"></i>{{ __('Remove') }}
                        </span>
                        <span x-show="removingKey === key" x-cloak class="inline-flex items-center">
                            <i class="ri-loader-4-line animate-spin me-1" aria-hidden="true"></i>{{ __('Removing...') }}
                        </span>
                    </button>
                </div>
            </div>
        </template>
    </div>

    <div class="mt-3 relative z-30">
        <button
            type="button"
            class="ti-btn ti-btn-sm ti-btn-outline-primary hrms-family-action-btn"
            @click.prevent="addRow()"
            :disabled="adding || !!removingKey"
            :class="{ 'opacity-70 cursor-wait pointer-events-none': adding }"
        >
            <span class="inline-flex items-center" x-show="!adding">
                <span class="me-1 font-semibold" aria-hidden="true">+</span>{{ __('Add More') }}
            </span>
            <span class="inline-flex items-center" x-show="adding" x-cloak>
                <i class="ri-loader-4-line animate-spin me-1" aria-hidden="true"></i>{{ __('Adding...') }}
            </span>
        </button>
    </div>
</div>