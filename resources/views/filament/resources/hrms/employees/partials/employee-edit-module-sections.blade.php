@php
    // Do not loadMissing view relations here — this partial re-renders on every Livewire
    // request and that eager-load made the page blank/blur while remorphing.
    $panelsOnly = $panelsOnly ?? false;
    $modules = \App\Support\HrmsEmployeeModuleCatalog::accordionModulesForEmployee($this->record);
@endphp

@if(! $panelsOnly)
<div class="ad-accordion hrms-employee-edit-modules">
@endif
    @php
        $focusedEmployeeModule = $this->focusedEmployeeModule ?? null;
    @endphp
    @foreach($modules as $module)
        @php
            $moduleKey = $module['key'];
            $isReady = (bool) ($this->readyModules[$moduleKey] ?? false);
            $moduleEpoch = (int) ($this->moduleReloadEpoch[$moduleKey] ?? 0);
            $isFocused = $focusedEmployeeModule === $moduleKey;
        @endphp
        <x-hrms.ad-accordion-step
            :step-key="$moduleKey"
            :icon="$module['icon']"
            :title="$module['title']"
            mode="form"
            :show-progress="false"
            lazy-method="ensureModuleFormReady"
            :ready="$isReady"
            :reload-on-open="true"
            :close-others="true"
            :initial-open="$isFocused"
        >
            {{-- Only the focused module mounts — avoids stacking forms that block later Livewire calls. --}}
            <div
                class="hrms-ref-form-user-mgmt-layout hrms-employee-create-form-wrap space-y-3"
                wire:key="hrms-module-body-{{ $moduleKey }}-{{ $isReady ? 'ready' : 'pending' }}-e{{ $moduleEpoch }}-f{{ $isFocused ? '1' : '0' }}"
            >
                @if($isReady && $isFocused)
                    @include('filament.resources.hrms.employees.partials.employee-edit-module-form', [
                        'moduleKey' => $moduleKey,
                        'moduleEpoch' => $moduleEpoch,
                    ])
                @endif
            </div>
        </x-hrms.ad-accordion-step>
    @endforeach
@if(! $panelsOnly)
</div>
@endif
