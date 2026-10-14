@php
    $postingEmployeeId = (int) ($postingEmployeeId ?? ($this->actionEmployeeId ?: $this->record?->getKey()));
    $postingEpoch = (int) ($postingEpoch ?? ($this->moduleReloadEpoch['posting'] ?? 0));
    $createOnly = (bool) ($this->employeeModuleCreateOnly ?? false);

    $pf = $this->postingForm ?? [];
    $designationName = trim((string) ($pf['designationName'] ?? ''));
    $formPanelKey = 'form';
    $headerTitle = $designationName !== ''
        ? __('Posting 1 — :title', ['title' => $designationName])
        : ($createOnly ? __('Posting 1 — New posting / Transfer') : __('Posting 1'));
    $headerSub = $createOnly ? __('Expand to add') : __('Expand to edit');
@endphp

{{--
  Single nested ad-accordion (Training/Documents shell) wrapping the editable posting form.
  Posting is one cascade form — not a multi-row repeater — so Edit shows one panel only.
  History/read-only posting list belongs on the View page.
--}}
<div
    class="hrms-postings-edit-accordion w-full"
    x-data="{
        openKey: @js($formPanelKey),
        toggle(key) {
            this.openKey = this.openKey === key ? '' : key;
        },
        isOpen(key) {
            return this.openKey === key;
        },
    }"
>
    <div class="ad-accordion space-y-2">
        <div
            wire:key="edit-posting-form-panel-{{ $postingEmployeeId }}-e{{ $postingEpoch }}"
            class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
            :class="isOpen(@js($formPanelKey)) ? 'is-open' : ''"
        >
            <button
                type="button"
                class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                @click="toggle(@js($formPanelKey))"
                :aria-expanded="isOpen(@js($formPanelKey))"
            >
                <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                    1
                </div>
                <div class="ad-step-title-wrap min-w-0 flex-1">
                    <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                    <div class="ad-step-sub text-xs text-slate-500 mt-0.5">{{ $headerSub }}</div>
                </div>
                <svg
                    class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                    :class="isOpen(@js($formPanelKey)) ? 'rotate-180' : ''"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>

            <div x-show="isOpen(@js($formPanelKey))" x-cloak class="ad-step-panel border-t border-slate-100">
                <div class="ad-step-body-inner p-4">
                    {{--
                      Isolated child: cascade uses skipRender + JS (never remorphs Edit Employee).
                      Stable key keeps this island alive when other accordion modules remorph the parent.
                    --}}
                    <div id="hrms-module-posting-form" wire:key="hrms-posting-island-{{ $postingEmployeeId }}-e{{ $postingEpoch }}">
                        <livewire:hrms.employee-posting-form
                            wire:model="postingForm"
                            :action-employee-id="$postingEmployeeId"
                            :key="'hrms-posting-form-'.$postingEmployeeId.'-e'.$postingEpoch"
                        />
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
