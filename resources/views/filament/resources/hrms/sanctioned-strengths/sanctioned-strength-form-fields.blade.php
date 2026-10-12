@php
    use App\Support\HrmsOfficeScope;

    $twoCol = 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
    $fullCol = 'col-span-12';
    $isCreate = ! (isset($this->record) && $this->record && $this->record->exists);
    $returnTypeId = filled($this->returnEmployeeTypeId ?? null)
        ? (int) $this->returnEmployeeTypeId
        : (filled($this->data['employeeTypeId'] ?? null) ? (int) $this->data['employeeTypeId'] : null);
    $listUrl = $returnTypeId
        ? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::listUrlForEmployeeType($returnTypeId)
        : ($listUrl ?? \App\Filament\Resources\HrmsSanctionedStrengths\HrmsSanctionedStrengthResource::getUrl('index'));
    $wireSubmit = $isCreate ? 'create' : 'save';
    $submitText = $isCreate ? 'Save' : 'Update';
    $submitLoadingText = $isCreate ? 'Saving...' : 'Updating...';
    $requiresProject = (bool) ($requiresProject ?? (method_exists($this, 'requiresProject') ? $this->requiresProject() : false));
    $projectOptions = $projectOptions ?? (method_exists($this, 'projectOptions') ? $this->projectOptions() : []);
    $designationOptions = $designationOptions ?? (method_exists($this, 'designationOptions') ? $this->designationOptions() : []);
    $officeScopeOptions = HrmsOfficeScope::wingCreateDropdownOptions();
    $allocationRows = $this->allocationRows ?? [];
    $sanctionedTotal = max(0, (int) ($this->data['sanctioned'] ?? 0));
    $allocatedTotal = method_exists($this, 'allocatedSeatsTotal') ? $this->allocatedSeatsTotal() : 0;
    $remainingSeats = max(0, $sanctionedTotal - $allocatedTotal);
    $overAllocated = $allocatedTotal > $sanctionedTotal && $sanctionedTotal >= 0;
@endphp

<div class="box">
    <div class="box-header">
        <div class="box-title">{{ __('Sanctioned Strength') }}</div>
    </div>
    <div class="box-body">
        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
            @if ($requiresProject)
                <x-hrms.form-select-field
                    wireModel="data.projectId"
                    label="Project"
                    :required="true"
                    errorKey="data.projectId"
                    placeholder="Select Project"
                    :colSpan="$twoCol"
                    :options="$projectOptions"
                    :initialValue="$this->data['projectId'] ?? null"
                    :reactive="true"
                />
            @endif

            <div
                class="{{ $twoCol }}"
                wire:key="hrms-ss-designation-{{ $this->data['projectId'] ?? 'none' }}"
            >
                <x-hrms.form-select-field
                    wireModel="data.designationId"
                    label="Designation"
                    :required="true"
                    errorKey="data.designationId"
                    placeholder="Select Designation"
                    :colSpan="''"
                    :options="$designationOptions"
                    :initialValue="$this->data['designationId'] ?? null"
                />
            </div>

            <x-reusable-text-field
                wireModel="data.sanctioned"
                label="Sanctioned"
                :required="true"
                :htmlRequired="false"
                errorKey="data.sanctioned"
                placeholder="e.g. 10"
                :maxlength="5"
                :colSpan="$twoCol"
                modelModifier="live"
            />

            <x-hrms.form-select-field
                wireModel="data.status"
                label="Status"
                :required="true"
                errorKey="data.status"
                placeholder="Select Status"
                :colSpan="$twoCol"
                :options="[
                    'active' => 'Active',
                    'inactive' => 'Inactive',
                ]"
                :initialValue="$this->data['status'] ?? null"
            />

            <div class="{{ $fullCol }}">
                <label class="ti-form-label mb-2 block">{{ __('Remarks') }}</label>
                <textarea
                    wire:model="data.remarks"
                    class="form-control w-full"
                    rows="3"
                    maxlength="2000"
                    placeholder="{{ __('Optional remarks') }}"
                ></textarea>
                @error('data.remarks')
                    <p class="text-danger text-xs mt-1 mb-0">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Seat distribution by office --}}
        <div class="mt-6 pt-5 border-t border-defaultborder dark:border-white/10">
            <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
                <div class="min-w-0 flex-1">
                    <div class="box-title text-base mb-1">{{ __('Seat distribution') }}</div>
                    <p class="text-xs text-muted mb-0">
                        {{ __('At least one office allocation is required. Total allocated cannot exceed Sanctioned.') }}
                    </p>
                </div>
                <div
                    class="shrink-0 rounded-lg border border-defaultborder dark:border-white/10 bg-gray-50/80 dark:bg-black/10 px-3 py-2"
                    wire:key="hrms-ss-alloc-counter-{{ $sanctionedTotal }}-{{ $allocatedTotal }}"
                    role="status"
                    aria-live="polite"
                >
                    <div class="flex items-stretch divide-x divide-defaultborder dark:divide-white/10">
                        <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                            <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">{{ __('Allocated') }}</div>
                            <div @class([
                                'text-base font-semibold leading-none tabular-nums',
                                'text-danger' => $overAllocated,
                                'text-defaulttextcolor' => ! $overAllocated,
                            ])>{{ $allocatedTotal }}</div>
                        </div>
                        <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                            <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">{{ __('Sanctioned') }}</div>
                            <div class="text-base font-semibold leading-none tabular-nums text-defaulttextcolor">{{ $sanctionedTotal }}</div>
                        </div>
                        <div class="px-3 first:pl-1 last:pr-1 text-center min-w-[4.5rem]">
                            <div class="text-[0.65rem] uppercase tracking-wide text-muted leading-none mb-1">
                                {{ $overAllocated ? __('Over by') : __('Remaining') }}
                            </div>
                            <div @class([
                                'text-base font-semibold leading-none tabular-nums',
                                'text-danger' => $overAllocated,
                                'text-success' => ! $overAllocated && $remainingSeats > 0,
                                'text-defaulttextcolor' => ! $overAllocated && $remainingSeats === 0,
                            ])>
                                {{ $overAllocated ? ($allocatedTotal - $sanctionedTotal) : $remainingSeats }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @error('allocationTotal')
                <div class="mb-3 rounded-lg border border-danger/20 bg-danger/5 px-3 py-2 text-danger text-sm" role="alert">
                    {{ $message }}
                </div>
            @enderror

            <div class="space-y-4">
                @php
                    $cascadeOfficeScopes = [
                        HrmsOfficeScope::REGIONAL_AND_SUB,
                        HrmsOfficeScope::REGIONAL_OFFICE,
                        HrmsOfficeScope::SUB_OFFICE,
                    ];
                @endphp
                @foreach ($allocationRows as $uid => $row)
                    @php
                        $rowScope = (string) ($row['officeScope'] ?? '');
                        $needsBranch = HrmsOfficeScope::isRegionalAndSubUi($rowScope);
                        $canRemoveRow = count($allocationRows) > 1;
                        $wingBranchOptions = $needsBranch
                            ? HrmsOfficeScope::wingBranchOptionsForUiScope($rowScope)
                            : [];
                        $wingParentLabel = HrmsOfficeScope::wingBranchParentLabelForUiScope($rowScope);
                    @endphp
                    <div
                        class="rounded-lg border border-defaultborder dark:border-white/10 p-4"
                        wire:key="hrms-ss-alloc-row-{{ $uid }}"
                    >
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <span class="text-sm font-medium text-defaulttextcolor">
                                {{ __('Allocation') }} #{{ $loop->iteration }}
                            </span>
                            @if ($canRemoveRow)
                                <button
                                    type="button"
                                    class="ti-btn ti-btn-sm ti-btn-light text-danger"
                                    title="{{ __('Remove') }}"
                                    x-data="{ confirmId: @js('remove-ss-alloc-'.$uid), rowUid: @js($uid) }"
                                    x-on:click.prevent.stop="
                                        const rid = confirmId;
                                        const uid = rowUid;
                                        const handler = (e) => {
                                            if (e?.detail?.id !== rid) return;
                                            window.removeEventListener('confirmation-modal:result', handler);
                                            if (e?.detail?.accepted) {
                                                $wire.removeAllocationRow(uid);
                                            }
                                        };
                                        window.addEventListener('confirmation-modal:result', handler);
                                        window.dispatchEvent(new CustomEvent('confirmation-modal:open', { detail: {
                                            id: rid,
                                            title: @js(__('Remove allocation')),
                                            message: @js(__('Are you sure you want to remove this seat allocation row?')),
                                            acceptText: @js(__('Remove')),
                                            cancelText: @js(__('Cancel')),
                                            acceptIcon: 'ri-delete-bin-line',
                                            variant: 'danger',
                                        }}));
                                    "
                                >
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-12 sm:gap-x-6 gap-y-3 w-full">
                            {{-- Same Office type control as Wings create (/admin/wings/create) --}}
                            <div
                                class="{{ $twoCol }}"
                                wire:key="hrms-ss-alloc-scope-{{ $uid }}-{{ $rowScope !== '' ? $rowScope : 'none' }}"
                                x-data="{
                                    cascadeScopes: @js($cascadeOfficeScopes),
                                    showCascadeLoader: false,
                                    markCascadeFromEvent(event) {
                                        const li = event.target && event.target.closest
                                            ? event.target.closest('li[data-value]')
                                            : null;
                                        if (! li) {
                                            return;
                                        }
                                        const value = li.getAttribute('data-value');
                                        this.showCascadeLoader = this.cascadeScopes.includes(String(value ?? ''));
                                    },
                                }"
                                x-on:mousedown.capture="markCascadeFromEvent($event)"
                            >
                                <x-hrms.form-select-field
                                    wireModel="allocationRows.{{ $uid }}.officeScope"
                                    :label="__('Office type')"
                                    :required="true"
                                    errorKey="allocationRows.{{ $uid }}.officeScope"
                                    :options="$officeScopeOptions"
                                    :reactive="true"
                                    placeholder="{{ __('Select Office type') }}"
                                    :initialValue="filled($rowScope) ? $rowScope : null"
                                    colSpan=""
                                />
                                @if (! filled($rowScope))
                                    <p class="mt-2 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                                        <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                                        {{ __('Please select an office type first.') }}
                                    </p>
                                @endif
                                {{-- Alpine loader: Office type uses $wire.set (no input events). Show only for Regional / Sub. --}}
                                <div
                                    x-show="showCascadeLoader"
                                    x-cloak
                                    class="items-center gap-2 mt-2 text-sm text-primary flex"
                                    role="status"
                                    aria-live="polite"
                                >
                                    <i class="ri-loader-2-fill animate-spin text-base" aria-hidden="true"></i>
                                    <span>{{ __('Loading…') }}</span>
                                </div>
                            </div>

                            {{-- Regional / Sub Office only — do not show Head for Head Office in Sanctioned Strengths --}}
                            @if ($needsBranch)
                                <div
                                    class="{{ $twoCol }}"
                                    wire:key="hrms-ss-alloc-branch-{{ $uid }}-{{ $rowScope }}"
                                >
                                    <div
                                        wire:loading.class="opacity-60 pointer-events-none hrms-cascade-loading-active"
                                        wire:target="allocationRows.{{ $uid }}.officeScope"
                                    >
                                        <x-hrms.form-select-field
                                            wireModel="allocationRows.{{ $uid }}.branchParentId"
                                            :label="$wingParentLabel"
                                            :required="true"
                                            errorKey="allocationRows.{{ $uid }}.branchParentId"
                                            :options="$wingBranchOptions"
                                            :reactive="true"
                                            placeholder="{{ __('Select :label', ['label' => $wingParentLabel]) }}"
                                            :initialValue="$row['branchParentId'] ?? null"
                                            colSpan=""
                                        />
                                        @if ($wingBranchOptions === [])
                                            <p class="mt-1 text-xs text-muted flex items-center gap-1 mb-0" role="status">
                                                <i class="ri-information-line text-base shrink-0" aria-hidden="true"></i>
                                                @if ($rowScope === HrmsOfficeScope::SUB_OFFICE)
                                                    {{ __('No Sub Offices found. Add them under Settings → Organizational Structure first.') }}
                                                @else
                                                    {{ __('No Regional Offices found. Add them under Settings → Organizational Structure first.') }}
                                                @endif
                                            </p>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="{{ $twoCol }}">
                                <x-reusable-text-field
                                    wireModel="allocationRows.{{ $uid }}.seats"
                                    :label="__('Seat allocation')"
                                    :required="true"
                                    :htmlRequired="true"
                                    errorKey="allocationRows.{{ $uid }}.seats"
                                    placeholder="e.g. 5"
                                    :maxlength="5"
                                    colSpan=""
                                    modelModifier="live"
                                />
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button
                    type="button"
                    class="ti-btn ti-btn-outline-primary btn-wave inline-flex items-center"
                    wire:click="addAllocationRow"
                    wire:loading.attr="disabled"
                    wire:target="addAllocationRow"
                >
                    <i class="ri-add-line me-1" wire:loading.remove wire:target="addAllocationRow"></i>
                    <i class="ri-loader-4-line animate-spin me-1" wire:loading wire:target="addAllocationRow"></i>
                    {{ __('Add allocation') }}
                </button>
            </div>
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
            x-bind:disabled="!isFormValid || getMissingFieldLabels().length > 0"
            x-bind:class="{ 'pointer-events-none opacity-60': !isFormValid || getMissingFieldLabels().length > 0 }"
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
