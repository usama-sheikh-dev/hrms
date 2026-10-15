@props([
    'employee',
    'fieldGrid' => 'hrms-detail-dl grid grid-cols-12 gap-x-6 gap-y-3',
    'cardClass' => 'rounded-lg border border-slate-200/80 bg-white p-3',
    'stackClass' => 'space-y-2',
])

@php
    /** @var \App\Models\HrmsEmployee $employee */
    $rows = $employee->relationLoaded('disciplinaryActions')
        ? $employee->disciplinaryActions
        : $employee->disciplinaryActions()
            ->with(['penaltyType', 'penalty'])
            ->orderByDesc('actionDate')
            ->orderByDesc('id')
            ->get();

    if ($rows->isNotEmpty() && ! $rows->first()?->relationLoaded('penaltyType')) {
        $rows->load(['penaltyType', 'penalty']);
    }

    $formatDate = static function ($value): string {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('d-m-Y');
        }

        return filled($value) ? (string) $value : '—';
    };
@endphp

@if($rows->isNotEmpty())
    {{-- Nested ad-accordion panels (same pattern as Training); children stay closed until expanded. --}}
    <div
        class="{{ $stackClass }} hrms-disciplinary-view-accordion"
        x-data="{
            openKey: '',
            toggle(key) {
                this.openKey = this.openKey === key ? '' : key;
            },
            isOpen(key) {
                return this.openKey === key;
            },
        }"
    >
        <div class="ad-accordion space-y-2">
            @foreach($rows as $row)
                @php
                    $key = (string) $row->getKey();
                    $index = $loop->iteration;
                    $typeLabel = $row->typeDisplayName();
                    $penaltyLabel = $row->penaltyDisplayName();
                    $dateLabel = $formatDate($row->actionDate);
                    $typeOk = filled($typeLabel) && $typeLabel !== '—';
                    $penaltyOk = filled($penaltyLabel) && $penaltyLabel !== '—';
                    $headerTitle = ($typeOk || $penaltyOk)
                        ? __('Proceeding :n — :summary', [
                            'n' => $index,
                            'summary' => trim(
                                ($typeOk ? $typeLabel : '')
                                .($typeOk && $penaltyOk ? ' · ' : '')
                                .($penaltyOk ? $penaltyLabel : '')
                            ),
                        ])
                        : __('Proceeding :n', ['n' => $index]);
                @endphp
                <div
                    wire:key="view-disciplinary-{{ $key }}"
                    class="ad-step hover:shadow-md transition-shadow duration-200 rounded-lg border border-slate-200 bg-white overflow-hidden"
                    :class="isOpen(@js($key)) ? 'is-open' : ''"
                >
                    <button
                        type="button"
                        class="ad-step-head w-full flex items-center gap-3 px-4 py-3 text-start hover:bg-slate-50/80 transition-colors"
                        @click="toggle(@js($key))"
                        :aria-expanded="isOpen(@js($key))"
                    >
                        <div class="ad-step-num inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary text-sm font-semibold">
                            {{ $index }}
                        </div>
                        <div class="ad-step-title-wrap min-w-0 flex-1">
                            <div class="ad-step-title text-sm font-semibold text-slate-900 truncate">{{ $headerTitle }}</div>
                            <div class="ad-step-sub text-xs text-slate-500 mt-0.5">
                                @if($dateLabel !== '—')
                                    {{ __('Date') }}: {{ $dateLabel }}
                                @else
                                    {{ __('Expand to view') }}
                                @endif
                                @if(filled($row->authority))
                                    · {{ $row->authority }}
                                @endif
                            </div>
                        </div>
                        <svg
                            class="ad-chevron h-5 w-5 shrink-0 text-slate-400 transition-transform duration-200"
                            :class="isOpen(@js($key)) ? 'rotate-180' : ''"
                            viewBox="0 0 24 24"
                            fill="none"
                            aria-hidden="true"
                        >
                            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <div x-show="isOpen(@js($key))" x-cloak class="ad-step-panel border-t border-slate-100">
                        <div class="ad-step-body-inner p-4">
                            <dl class="{{ $fieldGrid }}">
                                <x-hrms.detail-field :label="__('Type of Penalty')" :value="$typeLabel" />
                                <x-hrms.detail-field :label="__('Penalty')" :value="$penaltyLabel" />
                                <x-hrms.detail-field :label="__('Date of Penalty')" :value="$dateLabel" />
                                <x-hrms.detail-field :label="__('Authority')" :value="$row->authority" />
                                <x-hrms.detail-field :label="__('Remarks')" :value="$row->remarks" colSpan="full" />
                            </dl>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@else
    <p class="text-sm text-slate-500 mb-0">{{ __('No disciplinary proceedings recorded yet.') }}</p>
@endif
