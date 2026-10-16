@php
    $info = is_array($this->deputationForm['info'] ?? null) ? $this->deputationForm['info'] : [];
    $infoValue = static function (string $key) use ($info): string {
        $value = trim((string) ($info[$key] ?? ''));

        return $value !== '' ? $value : '—';
    };
    $twoCol = $twoCol ?? 'xl:col-span-6 lg:col-span-6 md:col-span-6 sm:col-span-12 col-span-12';
@endphp

@unless($inline ?? false)
    <div class="flex items-start justify-between gap-3 mb-4">
        <div class="min-w-0">
            <h3 class="text-lg font-semibold text-slate-900 mb-0">{{ __('Deputation (Out)') }}</h3>
            <p class="text-sm text-slate-600 mb-0 truncate">{{ $this->actionEmployeeLabel }}</p>
        </div>
        <button
            type="button"
            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors"
            wire:click="closeEmployeeActionModal"
            title="{{ __('Close') }}"
            aria-label="{{ __('Close') }}"
        >
            <i class="ri-close-line text-xl"></i>
        </button>
    </div>
@endunless

{{-- Employee context (read-only) — always visible above Add / rows. --}}
<div class="rounded-lg border border-slate-200 bg-slate-50/80 px-4 py-3 mb-4 dark:border-slate-700 dark:bg-slate-900/40">
    <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Employee information') }}</p>
    <div class="grid grid-cols-12 gap-x-6 gap-y-3">
        <x-hrms.detail-field :label="__('Parent Office')" :value="$infoValue('parentOffice')" :empty="'—'" />
        <x-hrms.detail-field :label="__('Designation')" :value="$infoValue('designation')" :empty="'—'" />
        <x-hrms.detail-field :label="__('Payscale')" :value="$infoValue('payScale')" :empty="'—'" />
        <x-hrms.detail-field :label="__('Date of Retirement')" :value="$infoValue('dateOfRetirement')" :empty="'—'" />
        <x-hrms.detail-field :label="__('File Number')" :value="$infoValue('fileNumber')" :empty="'—'" />
    </div>
</div>

@include('filament.resources.hrms.employees.partials.deputation-repeater', [
    'twoCol' => $twoCol,
    'inline' => $inline ?? true,
    'suppressInlineSave' => $suppressInlineSave ?? true,
])
